<?php

namespace Tests\Feature\Vehicle;

use App\Models\EmsAmbulance;
use App\Models\AmbulanceShift;
use App\Models\EmsDispatchTask;
use App\Models\EmsEvent;
use App\Models\OrgOrganization;
use App\Models\User;
use App\Models\VehicleDevice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * 车辆详情（接口文档 01 §4.5.2）的语义测试。
 *
 * 重点覆盖：基础台账字段与 orgName、lastLocation 判空与取值、
 * 当前任务只取未完结调度、当日班组（shift_date=今天）、车载设备列表。
 */
class VehicleDetailTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::query()->create([
            'login_name' => 'tester',
            'password_hash' => 'not-used-in-tests',
            'name' => '测试用户',
            'status' => 'ENABLED',
        ]), 'api');
    }

    private function createVehicle(array $attributes = []): EmsAmbulance
    {
        static $sequence = 0;
        $org = OrgOrganization::create([
            'org_code' => 'ORG-DET-'.(++$sequence),
            'name' => '华西医院',
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);
        $n = $sequence;

        return EmsAmbulance::create(array_merge([
            'vehicle_code' => 'VEH-'.$n,
            'plate_no' => '川A'.(2000 + $n).'急救',
            'org_id' => $org->id,
            'vehicle_type' => '监护型',
            'status' => 'STANDBY',
            'online' => true,
            'sync_status' => 'OK',
        ], $attributes));
    }

    private function detailUri(EmsAmbulance $vehicle): string
    {
        return '/api/v1/vehicles/'.$vehicle->id;
    }

    public function test_未登录_返回401(): void
    {
        $this->refreshApplication();

        $this->getJson('/api/v1/vehicles/1')->assertStatus(401);
    }

    public function test_车辆不存在_返回404且code为30001(): void
    {
        $this->getJson('/api/v1/vehicles/999999')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_非数字id_路由不匹配返回404(): void
    {
        $this->getJson('/api/v1/vehicles/abc')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_详情基础字段与org_name正确(): void
    {
        $vehicle = $this->createVehicle(['current_driver_name' => '张三']);

        $response = $this->getJson($this->detailUri($vehicle));

        $response->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.id', (string) $vehicle->id)
            ->assertJsonPath('data.vehicleCode', 'VEH-1')
            ->assertJsonPath('data.plateNo', $vehicle->plate_no)
            ->assertJsonPath('data.status', 'STANDBY')
            ->assertJsonPath('data.orgName', '华西医院')
            ->assertJsonPath('data.currentDriverName', '张三');
    }

    public function test_无定位时last_location为null(): void
    {
        $vehicle = $this->createVehicle(['last_located_at' => null]);

        $this->getJson($this->detailUri($vehicle))
            ->assertOk()
            ->assertJsonPath('data.lastLocation', null);
    }

    public function test_有定位时last_location正确(): void
    {
        $vehicle = $this->createVehicle([
            'last_location_lng' => 104.065,
            'last_location_lat' => 30.659,
            'last_located_at' => '2026-11-05 09:30:00',
        ]);

        $response = $this->getJson($this->detailUri($vehicle));

        $response->assertOk()
            ->assertJsonPath('data.lastLocation.longitude', 104.065)
            ->assertJsonPath('data.lastLocation.latitude', 30.659)
            ->assertJsonPath('data.lastLocation.locatedAt', '2026-11-05 09:30:00');
    }

    /** ems_event 的 occurred_at 为必填且不在模型 fillable，用 insert 造数 */
    private function createEvent(array $attributes): int
    {
        return (int) EmsEvent::query()->insertGetId(array_merge([
            'occurred_at' => '2026-11-05 09:00:00',
        ], $attributes), 'id');
    }

    public function test_当前任务与事件摘要正确(): void
    {
        $vehicle = $this->createVehicle();
        $eventId = $this->createEvent([
            'event_no' => 'EVT-2026-001',
            'status' => 'PROCESSING',
            'risk_level' => 'HIGH',
            'chief_complaint' => '车祸伤',
        ]);
        EmsDispatchTask::create([
            'task_no' => 'TASK-2026-001',
            'ambulance_id' => $vehicle->id,
            'event_id' => $eventId,
            'status' => 'DISPATCHED',
        ]);

        $response = $this->getJson($this->detailUri($vehicle));

        $response->assertOk()
            ->assertJsonPath('data.currentTask.taskNo', 'TASK-2026-001')
            ->assertJsonPath('data.currentTask.status', 'DISPATCHED')
            ->assertJsonPath('data.currentTask.eventId', (string) $eventId)
            ->assertJsonPath('data.currentTask.eventNo', 'EVT-2026-001')
            ->assertJsonPath('data.eventSummary.eventNo', 'EVT-2026-001')
            ->assertJsonPath('data.eventSummary.riskLevel', 'HIGH')
            ->assertJsonPath('data.eventSummary.chiefComplaint', '车祸伤');
    }

    public function test_完结任务不作为当前任务返回(): void
    {
        $vehicle = $this->createVehicle();
        $eventId = $this->createEvent([
            'event_no' => 'EVT-2026-002',
            'status' => 'CLOSED',
            'risk_level' => 'LOW',
            'chief_complaint' => '腹痛',
        ]);
        EmsDispatchTask::create([
            'task_no' => 'TASK-2026-002',
            'ambulance_id' => $vehicle->id,
            'event_id' => $eventId,
            'status' => 'COMPLETED',
        ]);

        $response = $this->getJson($this->detailUri($vehicle));

        $response->assertOk()
            ->assertJsonPath('data.currentTask', null)
            ->assertJsonPath('data.eventSummary', null);
    }

    public function test_当日班组与车载设备返回(): void
    {
        $vehicle = $this->createVehicle();
        // ems_ambulance_shift 无 updated_at 列，用 insert 造数
        AmbulanceShift::query()->insert([
            'ambulance_id' => $vehicle->id,
            'shift_date' => now()->toDateString(),
            'shift_type' => 'DAY',
            'start_at' => '2026-11-05 08:00:00',
            'end_at' => '2026-11-05 18:00:00',
            'created_at' => now(),
        ]);
        VehicleDevice::create([
            'ambulance_id' => $vehicle->id,
            'device_code' => 'CAM-001',
            'device_type' => 'CAMERA',
            'name' => '车内摄像头',
            'online' => true,
        ]);

        $response = $this->getJson($this->detailUri($vehicle));

        $response->assertOk()
            ->assertJsonPath('data.todayShifts.0.shiftType', 'DAY')
            ->assertJsonPath('data.devices.0.deviceCode', 'CAM-001')
            ->assertJsonPath('data.devices.0.online', true);
    }

    public function test_非当日班组不进入today_shifts(): void
    {
        $vehicle = $this->createVehicle();
        AmbulanceShift::query()->insert([
            'ambulance_id' => $vehicle->id,
            'shift_date' => now()->addDay()->toDateString(),
            'shift_type' => 'NIGHT',
            'start_at' => now()->addDay()->format('Y-m-d').' 20:00:00',
            'end_at' => now()->addDay()->format('Y-m-d').' 08:00:00',
            'created_at' => now(),
        ]);

        $this->getJson($this->detailUri($vehicle))
            ->assertOk()
            ->assertJsonPath('data.todayShifts', []);
    }
}

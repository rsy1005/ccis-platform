<?php

namespace Tests\Feature\Consultation;

use App\Services\Consultation\Room\RoomClientInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\ConsultationFixtures;
use Tests\Support\FakeRoomClient;
use Tests\TestCase;

/**
 * 01B §3.2.1 救护车一键发起远程会诊。
 *
 * 覆盖：只收车辆+专家、按车辆补全事件/患者、无任务允许发起、
 * 同车未结束即复用（含换专家）、建房失败降级、专家与车辆校验。
 */
class ConsultationQuickCreateTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    private const URL = '/api/v1/consultations/quick';

    private FakeRoomClient $room;

    private int $taskSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->room = new FakeRoomClient;
        $this->app->instance(RoomClientInterface::class, $this->room);
    }

    public function test_未登录返回401(): void
    {
        $this->postJson(self::URL, [])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_缺少车辆或专家返回422(): void
    {
        $viewer = $this->makeUser();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001)
            ->assertJsonPath('msg', '车辆不能为空');

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, ['vehicleId' => '1'])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001)
            ->assertJsonPath('msg', '会诊专家不能为空');
    }

    public function test_车辆不存在返回404(): void
    {
        $viewer = $this->makeUser();
        $doctor = $this->makeDoctor();

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'vehicleId' => '999999999',
                'targetDoctorId' => (string) $doctor->id,
            ])
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '车辆不存在');
    }

    public function test_专家不存在或非医生返回422(): void
    {
        $viewer = $this->makeUser();
        $vehicle = $this->makeAmbulance();
        $notDoctor = $this->makeUser(['occupation' => 'NURSE']);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'vehicleId' => (string) $vehicle->id,
                'targetDoctorId' => (string) $notDoctor->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 10001)
            ->assertJsonPath('msg', '会诊专家不存在或不可用');
    }

    public function test_无进行中任务也允许发起且患者事件为空(): void
    {
        $viewer = $this->makeUser();
        $doctor = $this->makeDoctor();
        $vehicle = $this->makeAmbulance();

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'vehicleId' => (string) $vehicle->id,
            'targetDoctorId' => (string) $doctor->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '发起成功')
            ->assertJsonPath('data.reused', false)
            ->assertJsonPath('data.source', 'AMBULANCE')
            ->assertJsonPath('data.title', '救护车远程会诊')
            ->assertJsonPath('data.eventId', null)
            ->assertJsonPath('data.patientId', null)
            ->assertJsonPath('data.patientName', null)
            ->assertJsonPath('data.vehicleId', (string) $vehicle->id)
            ->assertJsonPath('data.vehicleCode', $vehicle->vehicle_code)
            ->assertJsonPath('data.targetDoctorId', (string) $doctor->id)
            ->assertJsonPath('data.targetDoctorName', $doctor->name)
            ->assertJsonPath('data.targetOrgId', (string) $doctor->org_id)
            ->assertJsonPath('data.ownerJoinUrl', $this->room->ownerJoinUrl);

        $this->assertDatabaseHas('cst_consultation', [
            'id' => $response->json('data.id'),
            'source' => 'AMBULANCE',
            'vehicle_id' => $vehicle->id,
            'event_id' => null,
            'patient_id' => null,
            'applicant_id' => $viewer->id,
            'target_org_id' => $doctor->org_id,
            'target_dept_id' => $doctor->dept_id,
            'target_doctor_id' => $doctor->id,
        ]);
    }

    public function test_按车辆进行中任务补全事件与患者(): void
    {
        $viewer = $this->makeUser();
        $doctor = $this->makeDoctor();
        $vehicle = $this->makeAmbulance();
        $patient = $this->makePatient(['name' => '张三']);
        $eventId = $this->makeEventId(['patient_id' => $patient->id]);
        $this->makeActiveTask($vehicle->id, $eventId, $patient->id, $viewer->id);

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'vehicleId' => (string) $vehicle->id,
            'targetDoctorId' => (string) $doctor->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.eventId', (string) $eventId)
            ->assertJsonPath('data.patientId', (string) $patient->id)
            ->assertJsonPath('data.patientName', '张三')
            ->assertJsonPath('data.title', '救护车-张三');
    }

    public function test_任务无患者时回落到事件患者(): void
    {
        $viewer = $this->makeUser();
        $doctor = $this->makeDoctor();
        $vehicle = $this->makeAmbulance();
        $patient = $this->makePatient(['name' => '李四']);
        $eventId = $this->makeEventId(['patient_id' => $patient->id]);
        $this->makeActiveTask($vehicle->id, $eventId, null, $viewer->id);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'vehicleId' => (string) $vehicle->id,
                'targetDoctorId' => (string) $doctor->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.eventId', (string) $eventId)
            ->assertJsonPath('data.patientId', (string) $patient->id);
    }

    public function test_同车重复发起复用旧单(): void
    {
        $viewer = $this->makeUser();
        $doctor = $this->makeDoctor();
        $vehicle = $this->makeAmbulance();

        $body = [
            'vehicleId' => (string) $vehicle->id,
            'targetDoctorId' => (string) $doctor->id,
        ];

        $first = $this->actingAs($viewer, 'api')->postJson(self::URL, $body);
        $second = $this->actingAs($viewer, 'api')->postJson(self::URL, $body);

        $first->assertStatus(200)->assertJsonPath('data.reused', false);
        $second->assertStatus(200)
            ->assertJsonPath('data.reused', true)
            ->assertJsonPath('data.id', $first->json('data.id'))
            ->assertJsonPath('data.ownerJoinUrl', $this->room->ownerJoinUrl);

        $this->assertSame(1, \App\Models\CstConsultation::query()
            ->where('vehicle_id', $vehicle->id)
            ->count());
        $this->assertCount(2, $this->room->calls);
    }

    public function test_同车换专家仍复用旧单(): void
    {
        $viewer = $this->makeUser();
        $doctorA = $this->makeDoctor(['name' => '甲医生']);
        $doctorB = $this->makeDoctor(['name' => '乙医生']);
        $vehicle = $this->makeAmbulance();

        $first = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'vehicleId' => (string) $vehicle->id,
            'targetDoctorId' => (string) $doctorA->id,
        ]);

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'vehicleId' => (string) $vehicle->id,
                'targetDoctorId' => (string) $doctorB->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.reused', true)
            ->assertJsonPath('data.id', $first->json('data.id'))
            ->assertJsonPath('data.targetDoctorId', (string) $doctorA->id)
            ->assertJsonPath('data.targetDoctorName', '甲医生');
    }

    /**
     * 同车换专家复用时，新专家要被追加为参与方并收到邀请。
     *
     * 唯一索引 uk_cst_consultation_vehicle_event 限定「同车同事件只有一条未结束会诊」，
     * 换专家发起只能命中复用。此前复用时只给旧的目标医生发邀请，新专家什么都没收到；
     * 现在把新专家写成 cst_participant（role=3），他才能查看、入会并收到消息。
     */
    public function test_同车换专家复用时新专家被追加为参与方(): void
    {
        $viewer = $this->makeUser();
        $doctorA = $this->makeDoctor(['name' => '甲医生']);
        $doctorB = $this->makeDoctor(['name' => '乙医生']);
        $vehicle = $this->makeAmbulance();

        $first = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'vehicleId' => (string) $vehicle->id,
            'targetDoctorId' => (string) $doctorA->id,
        ]);
        $first->assertStatus(200)->assertJsonPath('data.reused', false);
        $consultationId = $first->json('data.id');

        $this->actingAs($viewer, 'api')
            ->postJson(self::URL, [
                'vehicleId' => (string) $vehicle->id,
                'targetDoctorId' => (string) $doctorB->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.reused', true)
            ->assertJsonPath('data.id', $consultationId)
            // 目标医生保持首轮的甲医生，不被第二轮覆盖
            ->assertJsonPath('data.targetDoctorId', (string) $doctorA->id);

        $this->assertDatabaseHas('cst_participant', [
            'consultation_id' => $consultationId,
            'user_id' => $doctorB->id,
            'role' => 3,
        ]);

        $this->assertDatabaseHas('msg_message', [
            'receiver_id' => $doctorB->id,
            'category' => 'CONSULTATION',
            'title' => '会诊邀请',
        ]);
    }

    public function test_会诊室建房失败时保留本地单并标记待重试(): void
    {
        $this->room->ok = false;

        $viewer = $this->makeUser();
        $doctor = $this->makeDoctor();
        $vehicle = $this->makeAmbulance();

        $response = $this->actingAs($viewer, 'api')->postJson(self::URL, [
            'vehicleId' => (string) $vehicle->id,
            'targetDoctorId' => (string) $doctor->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.mediaMode', 'PLACEHOLDER')
            ->assertJsonPath('data.rtcSyncStatus', 2)
            ->assertJsonPath('data.ownerJoinUrl', null);

        $this->assertStringContainsString('音视频未就绪', (string) $response->json('msg'));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeDoctor(array $attributes = []): \App\Models\User
    {
        return $this->makeUser(array_merge([
            'occupation' => 'DOCTOR',
            'org_id' => $this->makeOrg()->id,
            'dept_id' => null,
        ], $attributes));
    }

    private function makeActiveTask(
        int $vehicleId,
        int $eventId,
        ?int $patientId,
        int $operatorId
    ): int {
        $seq = ++$this->taskSeq;

        return (int) DB::table('ems_dispatch_task')->insertGetId([
            'task_no' => 'QTASK'.str_pad((string) $seq, 8, '0', STR_PAD_LEFT),
            'source' => 'MANUAL',
            'ambulance_id' => $vehicleId,
            'event_id' => $eventId,
            'patient_id' => $patientId,
            'status' => 'TRANSPORTING',
            'call_time' => now(),
            'address' => '测试地址',
            'sync_status' => 'NONE',
            'created_by' => $operatorId,
            'updated_by' => $operatorId,
        ]);
    }
}

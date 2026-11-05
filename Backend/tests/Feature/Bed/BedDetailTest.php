<?php

namespace Tests\Feature\Bed;

use App\Models\Bed;
use App\Models\BedAdmission;
use App\Models\DevDevice;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * 床位监护详情（接口文档 4.3.5）的语义测试。
 *
 * 重点：patient/camera/devices/vitals 四个块的来源与为空口径；
 * 一床一路摄像头；占位字段（playUrl/expireAt）允许为 null。
 */
class BedDetailTest extends TestCase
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

    private function createBed(array $attributes = []): Bed
    {
        static $sequence = 0;

        $org = OrgOrganization::create([
            'org_code' => uniqid('O'),
            'name' => '华西医院',
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);
        $dept = OrgDepartment::create(['org_id' => $org->id, 'name' => '急诊科']);

        return Bed::create(array_merge([
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'bed_no' => 'B'.(++$sequence),
            'bed_status' => Bed::STATUS_AVAILABLE,
        ], $attributes));
    }

    private function admitWithVitals(Bed $bed): BedAdmission
    {
        static $sequence = 0;
        $patient = PatPatient::create([
            'patient_no' => 'PAT-'.(++$sequence),
            'name' => '张三',
            'gender' => PatPatient::GENDER_MALE,
            'age' => 67,
        ]);

        return BedAdmission::create([
            'admission_no' => uniqid('A'),
            'patient_id' => $patient->id,
            'bed_id' => $bed->id,
            'org_id' => $bed->org_id,
            'dept_id' => $bed->dept_id,
            'admitted_at' => now(),
            'status' => BedAdmission::STATUS_ACTIVE,
            'diagnosis' => '急性心力衰竭',
            'severity' => BedAdmission::SEVERITY_CRITICAL,
            'latest_hr' => 88,
            'latest_spo2' => 96,
            'latest_rr' => 19,
            'latest_temp' => 37.2,
            'latest_nibp' => '126/78',
            'latest_news_score' => 3,
            'latest_vital_at' => Carbon::parse('2026-11-02 09:54:00'),
        ]);
    }

    public function test_未登录_返回401(): void
    {
        $this->refreshApplication();

        $this->getJson('/api/v1/beds/1')->assertStatus(401);
    }

    public function test_床位不存在_返回404(): void
    {
        $this->getJson('/api/v1/beds/999999')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001)
            ->assertJsonPath('msg', '床位不存在');
    }

    public function test_床位基础字段与文档一致(): void
    {
        $org = OrgOrganization::create([
            'org_code' => uniqid('O'),
            'name' => '省人民医院',
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);
        $dept = OrgDepartment::create(['org_id' => $org->id, 'name' => 'ICU', 'code' => uniqid('D')]);
        $bed = $this->createBed([
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'bed_status' => Bed::STATUS_OCCUPIED,
        ]);

        $response = $this->getJson('/api/v1/beds/'.$bed->id);

        $response->assertOk()
            ->assertJsonPath('data.bedId', (string) $bed->id)
            ->assertJsonPath('data.bedNo', $bed->bed_no)
            ->assertJsonPath('data.bedStatus', Bed::STATUS_OCCUPIED)
            ->assertJsonPath('data.updatedAt', fn (string $v) => preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $v) === 1);
    }

    public function test_在床患者与体征块完整(): void
    {
        $bed = $this->createBed(['bed_status' => Bed::STATUS_OCCUPIED]);
        $this->admitWithVitals($bed);

        $response = $this->getJson('/api/v1/beds/'.$bed->id);

        $response->assertOk()
            ->assertJsonPath('data.patient.id', fn ($v) => $v !== null && (string) $v === (string) $v)
            ->assertJsonPath('data.patient.name', '张三')
            ->assertJsonPath('data.patient.gender', PatPatient::GENDER_MALE)
            ->assertJsonPath('data.patient.age', 67)
            ->assertJsonPath('data.patient.diagnosis', '急性心力衰竭')
            ->assertJsonPath('data.patient.severity', BedAdmission::SEVERITY_CRITICAL)
            ->assertJsonPath('data.vitals.hr', 88)
            ->assertJsonPath('data.vitals.spo2', 96)
            ->assertJsonPath('data.vitals.rr', 19)
            ->assertJsonPath('data.vitals.temp', 37.2)
            ->assertJsonPath('data.vitals.nibp', '126/78')
            ->assertJsonPath('data.vitals.news', 3)
            ->assertJsonPath('data.vitals.measuredAt', '2026-11-02 09:54:00');
    }

    public function test_空床无患者与体征_返回null(): void
    {
        $bed = $this->createBed();

        $response = $this->getJson('/api/v1/beds/'.$bed->id);

        $response->assertOk()
            ->assertJsonPath('data.patient', null)
            ->assertJsonPath('data.vitals', null);
    }

    public function test_出床后患者不显示(): void
    {
        $bed = $this->createBed();
        $admission = $this->admitWithVitals($bed);
        $admission->update(['status' => BedAdmission::STATUS_DISCHARGED]);

        $this->getJson('/api/v1/beds/'.$bed->id)
            ->assertOk()
            ->assertJsonPath('data.patient', null)
            ->assertJsonPath('data.bedStatus', Bed::STATUS_AVAILABLE);
    }

    public function test_摄像头块取绑定_camer_a设备(): void
    {
        $bed = $this->createBed();
        DevDevice::create([
            'device_code' => 'CAM-ICU-03',
            'name' => '急诊科 03 床摄像头',
            'device_type' => 'CAMERA',
            'bed_id' => $bed->id,
            'status' => DevDevice::STATUS_BOUND,
            'collection_status' => DevDevice::COLLECTION_COLLECTING,
            'stream_url' => 'https://rtc.example.com/live/CAM-ICU-03?token=abc',
            'stream_expire_at' => Carbon::parse('2026-11-02 10:05:00'),
        ]);

        $response = $this->getJson('/api/v1/beds/'.$bed->id);

        $response->assertOk()
            ->assertJsonPath('data.camera.cameraId', 'CAM-ICU-03')
            ->assertJsonPath('data.camera.cameraName', '急诊科 03 床摄像头')
            ->assertJsonPath('data.camera.online', true)
            ->assertJsonPath('data.camera.playUrl', 'https://rtc.example.com/live/CAM-ICU-03?token=abc')
            ->assertJsonPath('data.camera.expireAt', '2026-11-02 10:05:00');
    }

    public function test_无绑定摄像头_返回null(): void
    {
        $bed = $this->createBed();

        $this->getJson('/api/v1/beds/'.$bed->id)
            ->assertOk()
            ->assertJsonPath('data.camera', null);
    }

    public function test_设备列表只读返回且字段映射正确(): void
    {
        $bed = $this->createBed();
        DevDevice::create([
            'device_code' => 'DEV-MON-001',
            'name' => '监护仪',
            'device_type' => 'MONITOR',
            'bed_id' => $bed->id,
            'status' => DevDevice::STATUS_BOUND,
            'collection_status' => DevDevice::COLLECTION_COLLECTING,
        ]);

        $response = $this->getJson('/api/v1/beds/'.$bed->id);

        $response->assertOk()
            ->assertJsonCount(1, 'data.devices')
            ->assertJsonPath('data.devices.0.code', 'DEV-MON-001')
            ->assertJsonPath('data.devices.0.name', '监护仪')
            ->assertJsonPath('data.devices.0.type', 'MONITOR')
            ->assertJsonPath('data.devices.0.collectionStatus', 'COLLECTING');
    }

    public function test_响应结构与接口文档一致(): void
    {
        $bed = $this->createBed(['bed_status' => Bed::STATUS_OCCUPIED]);
        $this->admitWithVitals($bed);

        $this->getJson('/api/v1/beds/'.$bed->id)
            ->assertOk()
            ->assertJsonStructure(['data' => [
                'bedId',
                'bedNo',
                'bedStatus',
                'patient' => ['id', 'name', 'gender', 'age', 'diagnosis', 'severity'],
                'camera',
                'devices',
                'vitals' => ['hr', 'spo2', 'rr', 'temp', 'nibp', 'news', 'measuredAt'],
                'updatedAt',
            ]]);
    }

    public function test_非数字id_路由不匹配返回404(): void
    {
        // /beds/{id} 带 whereNumber，非数字直接走路由 404（接口不存在）
        $this->getJson('/api/v1/beds/abc')
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }
}

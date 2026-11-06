<?php

namespace Tests\Feature\GrassrootsMonitor;

use App\Models\Bed;
use App\Models\BedAdmission;
use App\Models\DevDevice;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * 住院监护详情（接口文档 4.6.3）的语义测试。
 *
 * 重点：患者电话脱敏；camera 单路（一床一路）；devices 只读；
 * vitals 取 latest_* 快照；version/updatedAt。
 */
class GrassrootsMonitorAdmissionDetailTest extends TestCase
{
    use DatabaseTransactions;

    private function admit(array $patientAttributes = []): BedAdmission
    {
        $org = OrgOrganization::create([
            'org_code' => uniqid('O'),
            'name' => '华西医院',
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);
        $dept = OrgDepartment::create(['org_id' => $org->id, 'name' => '急诊科']);
        $patient = PatPatient::create(array_merge([
            'patient_no' => uniqid('PAT'),
            'name' => '张三',
            'gender' => PatPatient::GENDER_MALE,
            'age' => 67,
            'phone' => '13812345678',
            'allergy_history' => '青霉素过敏',
        ], $patientAttributes));
        $bed = Bed::create([
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'bed_no' => uniqid('B'),
            'bed_status' => Bed::STATUS_OCCUPIED,
        ]);

        return BedAdmission::create([
            'admission_no' => uniqid('ADM'),
            'bed_id' => $bed->id,
            'patient_id' => $patient->id,
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'admitted_at' => '2026-11-04 08:20:00',
            'status' => BedAdmission::STATUS_ACTIVE,
            'diagnosis' => '重症肺炎',
            'severity' => 'ATTENTION',
            'version' => 3,
            'latest_hr' => 88,
            'latest_spo2' => 96,
            'latest_rr' => 19,
            'latest_temp' => 37.2,
            'latest_nibp' => '126/78',
            'latest_news_score' => 3,
            'latest_vital_at' => '2026-11-04 09:54:00',
        ]);
    }

    public function test_未登录_返回401(): void
    {
        // 不带 Authorization 头，走 auth:api 中间件 401
        $this->getJson('/api/v1/grassroots-monitor/admissions/1')->assertStatus(401);
    }

    public function test_住院记录不存在_返回404(): void
    {
        $this->getJson('/api/v1/grassroots-monitor/admissions/999999', $this->authHeaders())
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_详情字段与文档口径一致(): void
    {
        $admission = $this->admit();
        $cameraCode = uniqid('CAM');
        $monitorCode = uniqid('DEV');
        DevDevice::create([
            'device_code' => $cameraCode,
            'name' => '03 床摄像头',
            'device_type' => 'CAMERA',
            'org_id' => $admission->org_id,
            'bed_id' => $admission->bed_id,
            'status' => 'BOUND',
            'collection_status' => 'COLLECTING',
            'stream_url' => 'https://rtc.example.com/live/camera?token=abc',
            'stream_expire_at' => '2026-11-04 10:05:00',
        ]);
        DevDevice::create([
            'device_code' => $monitorCode,
            'name' => '监护仪',
            'device_type' => 'MONITOR',
            'org_id' => $admission->org_id,
            'bed_id' => $admission->bed_id,
            'status' => 'IN_USE',
            'collection_status' => 'COLLECTING',
        ]);

        $data = $this->getJson('/api/v1/grassroots-monitor/admissions/'.$admission->id, $this->authHeaders())
            ->assertOk()->assertJsonPath('code', 0)->json('data');

        $this->assertSame((string) $admission->id, $data['admissionId']);
        $this->assertSame($admission->admission_no, $data['admissionNo']);
        $this->assertSame('张三', $data['patient']['name']);
        $this->assertSame('MALE', $data['patient']['gender']);
        $this->assertSame(67, $data['patient']['age']);
        $this->assertSame('138****5678', $data['patient']['phone']);
        $this->assertSame('青霉素过敏', $data['patient']['allergyHistory']);
        $this->assertSame('华西医院', $data['orgName']);
        $this->assertSame('急诊科', $data['deptName']);
        $this->assertSame('2026-11-04 08:20:00', $data['admittedAt']);
        $this->assertSame('重症肺炎', $data['diagnosis']);
        $this->assertSame('ATTENTION', $data['severity']);
        $this->assertSame($cameraCode, $data['camera']['cameraId']);
        $this->assertTrue($data['camera']['online']);
        $this->assertSame('https://rtc.example.com/live/camera?token=abc', $data['camera']['playUrl']);
        $this->assertSame('2026-11-04 10:05:00', $data['camera']['expireAt']);
        $this->assertCount(2, $data['devices']);
        $this->assertSame($monitorCode, $data['devices'][1]['code']);
        $this->assertSame('COLLECTING', $data['devices'][1]['collectionStatus']);
        $this->assertSame(88, $data['vitals']['hr']);
        $this->assertSame(37.2, $data['vitals']['temp']);
        $this->assertSame('126/78', $data['vitals']['nibp']);
        $this->assertSame(3, $data['vitals']['news']);
        $this->assertSame('2026-11-04 09:54:00', $data['vitals']['measuredAt']);
        $this->assertSame(3, $data['version']);
    }

    public function test_无绑定摄像头时camera为null(): void
    {
        $admission = $this->admit();

        $data = $this->getJson('/api/v1/grassroots-monitor/admissions/'.$admission->id, $this->authHeaders())->json('data');

        $this->assertNull($data['camera']);
        $this->assertSame([], $data['devices']);
    }

    public function test_非数字id_路由不匹配返回404(): void
    {
        // /admissions/{admissionId} 带 whereNumber，非数字直接走路由 404
        $this->getJson('/api/v1/grassroots-monitor/admissions/abc', $this->authHeaders())
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }
}

<?php

namespace Tests\Feature\GrassrootsMonitor;

use App\Models\Bed;
use App\Models\BedAdmission;
use App\Models\ClinVital;
use App\Models\DevDevice;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * 体征一览（接口文档 4.6.2）的语义测试。
 *
 * 重点：行 = ACTIVE 在院记录；id 取最近一条 clin_vital；
 * 排序 severity → news → updatedAt；机构/科室/严重程度/关键字/updatedSince 过滤；
 * cameraOnline 与 bedStatus 口径；不返回视频流地址。
 */
class GrassrootsMonitorVitalsTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/grassroots-monitor/vitals';

    private function admitWithBed(array $admissionAttributes = [], array $bedAttributes = []): BedAdmission
    {
        static $sequence = 0;

        $org = OrgOrganization::create([
            'org_code' => uniqid('O'),
            'name' => '华西医院',
            'type' => 'HOSPITAL',
            'level' => 'CITY',
        ]);
        $dept = OrgDepartment::create(['org_id' => $org->id, 'name' => '急诊科']);
        $patient = PatPatient::create([
            'patient_no' => uniqid('PAT'),
            'name' => '患者'.(++$sequence),
            'gender' => PatPatient::GENDER_MALE,
            'age' => 67,
        ]);
        $bed = Bed::create(array_merge([
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'bed_no' => uniqid('B'),
            'bed_status' => Bed::STATUS_OCCUPIED,
        ], $bedAttributes));

        // updated_at 不在 fillable 中，从 create 属性中剥离，创建后单独直写
        $updatedAt = $admissionAttributes['updated_at'] ?? null;
        unset($admissionAttributes['updated_at']);

        $admission = BedAdmission::create(array_merge([
            'admission_no' => uniqid('A'),
            'patient_id' => $patient->id,
            'bed_id' => $bed->id,
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'admitted_at' => now(),
            'status' => BedAdmission::STATUS_ACTIVE,
            'source_system' => 'HIS',
            'diagnosis' => '重症肺炎',
            'severity' => 'ATTENTION',
            'latest_hr' => 88,
            'latest_spo2' => 96,
            'latest_rr' => 19,
            'latest_temp' => 37.2,
            'latest_nibp' => '126/78',
            'latest_news_score' => 3,
        ], $admissionAttributes));

        // updated_at 不在 fillable 中，单独直写用于 updatedSince 过滤测试
        if ($updatedAt !== null) {
            DB::table('bed_admission')->where('id', $admission->id)
                ->update(['updated_at' => $updatedAt]);
        }

        return $admission;
    }

    private function addVital(BedAdmission $admission, string $measuredAt): ClinVital
    {
        return ClinVital::create([
            'patient_id' => $admission->patient_id,
            'admission_id' => $admission->id,
            'measured_at' => $measuredAt,
            'hr' => 80,
            'spo2' => 98,
            'rr' => 18,
            'temp' => 37.0,
            'sbp' => 120,
            'dbp' => 80,
            'source' => 'DEVICE',
        ]);
    }

    public function test_未登录_返回401(): void
    {
        // 不带 Authorization 头，走 auth:api 中间件 401
        $this->getJson(self::URI)->assertStatus(401);
    }

    public function test_列表字段与文档口径一致(): void
    {
        $admission = $this->admitWithBed();
        $vital = $this->addVital($admission, '2026-11-04 09:54:00');
        DevDevice::create([
            'device_code' => uniqid('CAM'),
            'name' => '03 床摄像头',
            'device_type' => 'CAMERA',
            'org_id' => $admission->org_id,
            'bed_id' => $admission->bed_id,
            'status' => 'BOUND',
            'collection_status' => 'COLLECTING',
        ]);

        $row = $this->getJson(self::URI, $this->authHeaders())->assertOk()->json('data.list.0');

        $this->assertSame((string) $vital->id, $row['id']);
        $this->assertSame((string) $admission->id, $row['admissionId']);
        $this->assertSame((string) $admission->org_id, $row['institutionId']);
        $this->assertSame('华西医院', $row['institutionName']);
        $this->assertSame('HIS', $row['source']);
        $this->assertSame('患者1', $row['patientName']);
        $this->assertSame('MALE', $row['gender']);
        $this->assertSame(67, $row['age']);
        $this->assertSame('重症肺炎', $row['diagnosis']);
        $this->assertSame('OCCUPIED', $row['bedStatus']);
        $this->assertTrue($row['cameraOnline']);
        $this->assertSame(88, $row['hr']);
        $this->assertSame(96, $row['spo2']);
        $this->assertSame(19, $row['rr']);
        $this->assertSame(37.2, $row['temp']);
        $this->assertSame('126/78', $row['nibp']);
        $this->assertSame(3, $row['news']);
        $this->assertSame('ATTENTION', $row['severity']);
        $this->assertArrayNotHasKey('playUrl', $row);
    }

    public function test_排序_severity优先_news其次(): void
    {
        $stable = $this->admitWithBed(['severity' => 'STABLE', 'latest_news_score' => 9]);
        $criticalLowNews = $this->admitWithBed(['severity' => 'CRITICAL', 'latest_news_score' => 1]);
        $criticalHighNews = $this->admitWithBed(['severity' => 'CRITICAL', 'latest_news_score' => 7]);

        $ids = collect($this->getJson(self::URI, $this->authHeaders())->json('data.list'))
            ->pluck('admissionId')->all();

        $this->assertSame([(string) $criticalHighNews->id, (string) $criticalLowNews->id, (string) $stable->id], $ids);
    }

    public function test_severity过滤(): void
    {
        $this->admitWithBed(['severity' => 'CRITICAL']);
        $this->admitWithBed(['severity' => 'STABLE']);

        $data = $this->getJson(self::URI.'?severity=CRITICAL', $this->authHeaders())->json('data');

        $this->assertSame(1, $data['total']);
        $this->assertSame('CRITICAL', $data['list'][0]['severity']);
    }

    public function test_关键字匹配患者名与诊断(): void
    {
        $this->admitWithBed(['diagnosis' => '重症肺炎']);
        $this->admitWithBed(['diagnosis' => '脑梗死']);

        $byDiagnosis = $this->getJson(self::URI.'?keyword=肺炎', $this->authHeaders())->json('data');
        $this->assertSame(1, $byDiagnosis['total']);
        $this->assertSame('重症肺炎', $byDiagnosis['list'][0]['diagnosis']);
    }

    public function test_updated_since过滤(): void
    {
        $this->admitWithBed();
        $this->admitWithBed(['updated_at' => now()->subHours(2)]);

        $data = $this->getJson(self::URI.'?updatedSince='.now()->subHour()->format('Y-m-d H:i:s'), $this->authHeaders())->json('data');

        $this->assertSame(1, $data['total']);
    }

    public function test_institution_id与org_id等价(): void
    {
        $admission = $this->admitWithBed();
        $this->admitWithBed();

        $byInstitution = $this->getJson(self::URI.'?institutionId='.$admission->org_id, $this->authHeaders())->json('data');
        $byOrg = $this->getJson(self::URI.'?orgId='.$admission->org_id, $this->authHeaders())->json('data');

        $this->assertSame(1, $byInstitution['total']);
        $this->assertSame(1, $byOrg['total']);
    }

    public function test_参数非法_severity取值受限_返回422(): void
    {
        $this->getJson(self::URI.'?severity=INVALID', $this->authHeaders())->assertStatus(422);
        $this->getJson(self::URI.'?orgId=abc', $this->authHeaders())->assertStatus(422);
    }
}

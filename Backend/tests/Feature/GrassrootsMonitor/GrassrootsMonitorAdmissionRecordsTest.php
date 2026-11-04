<?php

namespace Tests\Feature\GrassrootsMonitor;

use App\Models\BedAdmission;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\SysAttachment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * 分类记录（接口文档 4.6.4）的语义测试。
 *
 * 重点：type 必填且取值受限；按 occurred_at 区间过滤；
 * 附件取 sys_attachment（biz_type=CLIN_RECORD）URL 列表。
 */
class GrassrootsMonitorAdmissionRecordsTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/grassroots-monitor/admissions';

    private function admit(): BedAdmission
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
            'name' => '患者'.$sequence,
            'gender' => PatPatient::GENDER_MALE,
            'age' => 50,
        ]);

        return BedAdmission::create([
            'admission_no' => uniqid('A'),
            'patient_id' => $patient->id,
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'admitted_at' => now(),
            'status' => BedAdmission::STATUS_ACTIVE,
        ]);
    }

    private function addRecord(int $admissionId, int $patientId, array $attributes = []): int
    {
        return DB::table('clin_record')->insertGetId(array_merge([
            'scope' => 'INPATIENT',
            'record_type' => 'NURSING',
            'patient_id' => $patientId,
            'admission_id' => $admissionId,
            'occurred_at' => '2026-11-04 09:30:00',
            'content' => '协助翻身拍背，皮肤完整',
            'operator_name' => '李护士',
            'unit' => '次',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    public function test_未登录_返回401(): void
    {
        // 不带 Authorization 头，走 auth:api 中间件 401
        $this->getJson(self::URI.'/1/records')->assertStatus(401);
    }

    public function test_type必填且取值受限(): void
    {
        $admission = $this->admit();
        $uri = self::URI."/{$admission->id}/records";

        $this->getJson($uri, $this->authHeaders())->assertStatus(422);
        $this->getJson($uri.'?type=INVALID', $this->authHeaders())->assertStatus(422);
    }

    public function test_住院记录不存在_返回404(): void
    {
        $this->getJson(self::URI.'/999999/records?type=NURSING', $this->authHeaders())
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_按类型分页并返回附件_url(): void
    {
        $admission = $this->admit();
        $recordId = $this->addRecord($admission->id, $admission->patient_id);
        $this->addRecord($admission->id, $admission->patient_id, [
            'record_type' => 'MEDICATION',
            'content' => '去甲肾上腺素泵入',
        ]);
        SysAttachment::create([
            'biz_type' => 'CLIN_RECORD',
            'biz_id' => $recordId,
            'url' => 'https://oss.example.com/attachment/nursing.jpg',
        ]);

        $data = $this->getJson(self::URI."/{$admission->id}/records?type=NURSING", $this->authHeaders())
            ->assertOk()->assertJsonPath('code', 0)->json('data');

        $this->assertSame(1, $data['total']);
        $row = $data['list'][0];
        $this->assertSame('NURSING', $row['type']);
        $this->assertSame('2026-11-04 09:30:00', $row['time']);
        $this->assertSame('协助翻身拍背，皮肤完整', $row['content']);
        $this->assertSame('李护士', $row['operator']);
        $this->assertSame('次', $row['unit']);
        $this->assertSame(['https://oss.example.com/attachment/nursing.jpg'], $row['attachmentUrls']);

        $medication = $this->getJson(self::URI."/{$admission->id}/records?type=MEDICATION", $this->authHeaders())->json('data');
        $this->assertSame(1, $medication['total']);
    }

    public function test_时间区间过滤(): void
    {
        $admission = $this->admit();
        $this->addRecord($admission->id, $admission->patient_id, ['occurred_at' => '2026-11-04 08:00:00']);
        $this->addRecord($admission->id, $admission->patient_id, ['occurred_at' => '2026-11-04 10:00:00']);

        $data = $this->getJson(
            self::URI."/{$admission->id}/records?type=NURSING&startAt=2026-11-04 09:00:00&endAt=2026-11-04 11:00:00",
            $this->authHeaders(),
        )->json('data');

        $this->assertSame(1, $data['total']);
        $this->assertSame('2026-11-04 10:00:00', $data['list'][0]['time']);
    }
}

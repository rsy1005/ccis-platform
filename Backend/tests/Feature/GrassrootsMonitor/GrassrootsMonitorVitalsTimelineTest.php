<?php

namespace Tests\Feature\GrassrootsMonitor;

use App\Models\BedAdmission;
use App\Models\ClinNewsScore;
use App\Models\ClinVital;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * 体征时序（接口文档 4.6.5）的语义测试。
 *
 * 重点：时间窗二选一（hours 与 startAt/endAt 互斥）；分桶降采样（桶内取末条）；
 * maxPoints 抽稀保序升序；nibp 由 sbp/dbp 拼接；news 取最近评分；
 * metrics 子集只带请求指标。
 */
class GrassrootsMonitorVitalsTimelineTest extends TestCase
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
            'age' => 60,
        ]);

        return BedAdmission::create([
            'admission_no' => uniqid('A'),
            'patient_id' => $patient->id,
            'org_id' => $org->id,
            'dept_id' => $dept->id,
            'admitted_at' => now()->subDays(2),
            'status' => BedAdmission::STATUS_ACTIVE,
        ]);
    }

    private function addVital(int $admissionId, int $patientId, string $measuredAt, array $attributes = []): ClinVital
    {
        $vital = ClinVital::create(array_merge([
            'patient_id' => $patientId,
            'admission_id' => $admissionId,
            'measured_at' => $measuredAt,
            'hr' => 88,
            'spo2' => 96,
            'rr' => 19,
            'temp' => 37.2,
            'sbp' => 126,
            'dbp' => 78,
            'source' => 'DEVICE',
        ], $attributes));

        ClinNewsScore::create([
            'patient_id' => $patientId,
            'admission_id' => $admissionId,
            'vital_id' => $vital->id,
            'total_score' => 3,
            'risk_level' => 'LOW',
            'rule_version' => 'V1',
            'calculated_at' => $measuredAt,
        ]);

        return $vital;
    }

    public function test_未登录_返回401(): void
    {
        // 不带 Authorization 头，走 auth:api 中间件 401
        $this->getJson(self::URI.'/1/vitals')->assertStatus(401);
    }

    public function test_住院记录不存在_返回404(): void
    {
        $this->getJson(self::URI.'/999999/vitals', $this->authHeaders())
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_hours与start_at互斥(): void
    {
        $admission = $this->admit();
        $uri = self::URI."/{$admission->id}/vitals?hours=24&startAt=2026-11-04 00:00:00&endAt=2026-11-04 10:00:00";

        $this->getJson($uri, $this->authHeaders())->assertStatus(422);
    }

    public function test_显式区间返回且按时间升序(): void
    {
        $admission = $this->admit();
        $this->addVital($admission->id, $admission->patient_id, '2026-11-04 09:55:00');
        $this->addVital($admission->id, $admission->patient_id, '2026-11-04 09:50:00');

        $data = $this->getJson(
            self::URI."/{$admission->id}/vitals?startAt=2026-11-04 09:00:00&endAt=2026-11-04 10:00:00",
            $this->authHeaders(),
        )->assertOk()->assertJsonPath('code', 0)->json('data');

        $this->assertSame((string) $admission->id, $data['admissionId']);
        $this->assertSame('5m', $data['interval']);
        $this->assertSame(2, $data['pointCount']);
        $this->assertSame('2026-11-04 09:50:00', $data['points'][0]['time']);
        $this->assertSame('2026-11-04 09:55:00', $data['points'][1]['time']);
        $this->assertSame(88, $data['points'][0]['hr']);
        $this->assertSame('126/78', $data['points'][0]['nibp']);
        $this->assertSame(3, $data['points'][0]['news']);
    }

    public function test_同桶多条取桶内最后一条(): void
    {
        $admission = $this->admit();
        // 同一 5 分钟桶（09:50—09:55）内的两条，后到的覆盖先到的
        $this->addVital($admission->id, $admission->patient_id, '2026-11-04 09:51:00', ['hr' => 70]);
        $this->addVital($admission->id, $admission->patient_id, '2026-11-04 09:54:00', ['hr' => 92]);
        // 相邻桶一条
        $this->addVital($admission->id, $admission->patient_id, '2026-11-04 09:57:00', ['hr' => 95]);

        $data = $this->getJson(
            self::URI."/{$admission->id}/vitals?startAt=2026-11-04 09:00:00&endAt=2026-11-04 10:00:00",
            $this->authHeaders(),
        )->json('data');

        $this->assertSame(2, $data['pointCount']);
        $this->assertSame('2026-11-04 09:50:00', $data['points'][0]['time']);
        $this->assertSame(92, $data['points'][0]['hr']);
        $this->assertSame('2026-11-04 09:55:00', $data['points'][1]['time']);
        $this->assertSame(95, $data['points'][1]['hr']);
    }

    public function test_max_points抽稀(): void
    {
        $admission = $this->admit();

        for ($i = 0; $i < 10; $i++) {
            $this->addVital($admission->id, $admission->patient_id, '2026-11-04 09:'.str_pad((string) ($i * 5 % 60), 2, '0', STR_PAD_LEFT).':00', ['hr' => 80 + $i]);
        }

        $data = $this->getJson(
            self::URI."/{$admission->id}/vitals?startAt=2026-11-04 09:00:00&endAt=2026-11-04 10:00:00&maxPoints=3",
            $this->authHeaders(),
        )->json('data');

        $this->assertSame(3, $data['pointCount']);
        $times = collect($data['points'])->pluck('time')->all();
        $this->assertSame('2026-11-04 09:45:00', end($times));
    }

    public function test_metrics子集只带请求指标(): void
    {
        $admission = $this->admit();
        $this->addVital($admission->id, $admission->patient_id, '2026-11-04 09:50:00');

        $point = $this->getJson(
            self::URI."/{$admission->id}/vitals?startAt=2026-11-04 09:00:00&endAt=2026-11-04 10:00:00&metrics=hr,spo2",
            $this->authHeaders(),
        )->json('data.points.0');

        $this->assertSame(['time', 'hr', 'spo2'], array_keys($point));
        $this->assertSame(88, $point['hr']);
        $this->assertSame(96, $point['spo2']);
    }

    public function test_interval一小时分桶(): void
    {
        $admission = $this->admit();
        $this->addVital($admission->id, $admission->patient_id, '2026-11-04 09:10:00', ['hr' => 70]);
        $this->addVital($admission->id, $admission->patient_id, '2026-11-04 09:50:00', ['hr' => 90]);

        $data = $this->getJson(
            self::URI."/{$admission->id}/vitals?startAt=2026-11-04 09:00:00&endAt=2026-11-04 10:00:00&interval=1h",
            $this->authHeaders(),
        )->json('data');

        $this->assertSame(1, $data['pointCount']);
        $this->assertSame('2026-11-04 09:00:00', $data['points'][0]['time']);
        $this->assertSame(90, $data['points'][0]['hr']);
    }

    public function test_参数非法_hours超上限与interval取值受限_返回422(): void
    {
        // hours 上限 72；interval 只允许 5m/1h。校验先于业务，无需真实住院记录
        $this->getJson(self::URI.'/1/vitals?hours=73', $this->authHeaders())->assertStatus(422);
        $this->getJson(self::URI.'/1/vitals?interval=10m', $this->authHeaders())->assertStatus(422);
        $this->getJson(self::URI.'/1/vitals?metrics=hr,ecg', $this->authHeaders())->assertStatus(422);
    }
}

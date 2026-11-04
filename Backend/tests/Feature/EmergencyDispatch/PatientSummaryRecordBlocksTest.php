<?php

namespace Tests\Feature\EmergencyDispatch;

use App\Models\ClinMedicationRecord;
use App\Models\ClinNewsScore;
use App\Models\ClinNursingRecord;
use App\Models\PatPatient;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * 患者统一摘要记录类子块（4.4.17 契约扩展）的语义测试。
 *
 * 重点：NEWS 历史/院前病历/病程/用药/护理五块均为 total + 最近 5 条 +
 * truncated + missingReason；scope 区分院前与病程；既有 blocks 字段不受影响。
 */
class PatientSummaryRecordBlocksTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/patients';

    private function createPatient(): PatPatient
    {
        return PatPatient::create([
            'patient_no' => uniqid('PAT'),
            'name' => '摘要患者'.uniqid(),
            'patient_type' => 'FORMAL',
            'identity_status' => 'LINKED',
            'gender' => PatPatient::GENDER_MALE,
            'gender_code' => '1',
            'age' => 55,
            'age_unit' => 'YEAR',
            'stage' => 'CONSULTING',
        ]);
    }

    private function addRecord(int $patientId, array $attributes = []): int
    {
        return DB::table('clin_record')->insertGetId(array_merge([
            'record_no' => uniqid('R'),
            'scope' => 'INPATIENT',
            'record_type' => 'OTHER',
            'patient_id' => $patientId,
            'occurred_at' => '2026-11-04 09:00:00',
            'content' => '病程记录内容',
            'operator_name' => '王医生',
            'source_system' => 'LOCAL',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    public function test_未登录_返回401(): void
    {
        $this->getJson(self::URI.'/1/summary')->assertStatus(401);
    }

    public function test_患者不存在_返回404(): void
    {
        $this->getJson(self::URI.'/999999/summary', $this->authHeaders())
            ->assertStatus(404)
            ->assertJsonPath('code', 30001);
    }

    public function test_无记录时五块missing_reason为_n_o_record(): void
    {
        $patient = $this->createPatient();

        $data = $this->getJson(self::URI."/{$patient->id}/summary", $this->authHeaders())
            ->assertOk()->assertJsonPath('code', 0)->json('data');

        foreach (['newsHistory', 'prehospitalRecords', 'courseRecords', 'medicationRecords', 'nursingRecords'] as $key) {
            $this->assertSame(0, $data[$key]['total'], $key);
            $this->assertSame([], $data[$key]['items'], $key);
            $this->assertFalse($data[$key]['truncated'], $key);
            $this->assertSame('NO_RECORD', $data[$key]['missingReason'], $key);
        }

        // 既有契约不受影响：blocks 五段仍在
        $this->assertSame(
            ['EXAM', 'TREATMENT', 'OPINION', 'RISK', 'TODO'],
            array_keys($data['blocks']),
        );
    }

    public function test_news历史取最近五条并标记truncated(): void
    {
        $patient = $this->createPatient();

        for ($i = 1; $i <= 6; $i++) {
            ClinNewsScore::create([
                'patient_id' => $patient->id,
                'total_score' => $i,
                'risk_level' => $i >= 5 ? 'HIGH' : ($i >= 3 ? 'MEDIUM' : 'LOW'),
                'rule_version' => 'V1',
                'calculated_at' => '2026-11-04 '.sprintf('%02d', $i).':00:00',
                'source' => 'SYSTEM',
            ]);
        }

        $block = $this->getJson(self::URI."/{$patient->id}/summary", $this->authHeaders())->json('data.newsHistory');

        $this->assertSame(6, $block['total']);
        $this->assertCount(5, $block['items']);
        $this->assertTrue($block['truncated']);
        $this->assertNull($block['missingReason']);
        // 按计算时间倒序，首条是最近一次评分
        $this->assertSame(6, $block['items'][0]['totalScore']);
    }

    public function test_院前与病程按scope分块(): void
    {
        $patient = $this->createPatient();
        $this->addRecord($patient->id, [
            'scope' => 'PREHOSPITAL',
            'record_type' => 'PREHOSPITAL_FORM',
            'chief_complaint' => '胸痛 2 小时',
            'content' => '120 院前病历',
        ]);
        $this->addRecord($patient->id, [
            'record_type' => 'OTHER',
            'content' => '住院病程记录',
        ]);

        $data = $this->getJson(self::URI."/{$patient->id}/summary", $this->authHeaders())->json('data');

        $this->assertSame(1, $data['prehospitalRecords']['total']);
        $this->assertSame('胸痛 2 小时', $data['prehospitalRecords']['items'][0]['chiefComplaint']);
        $this->assertSame(1, $data['courseRecords']['total']);
        $this->assertSame('住院病程记录', $data['courseRecords']['items'][0]['content']);
        $this->assertSame('王医生', $data['courseRecords']['items'][0]['operatorName']);
    }

    public function test_用药与护理记录子块(): void
    {
        $patient = $this->createPatient();

        ClinMedicationRecord::create([
            'record_no' => uniqid('M'),
            'patient_id' => $patient->id,
            'drug_name' => '阿司匹林',
            'dosage' => 300,
            'unit' => 'mg',
            'route' => 'PO',
            'frequency' => 'ST',
            'executed_at' => '2026-11-04 08:35:00',
            'executor_name' => '李护士',
            'exec_status' => 'DONE',
            'source_system' => 'LOCAL',
        ]);
        ClinNursingRecord::create([
            'record_no' => uniqid('N'),
            'patient_id' => $patient->id,
            'nursing_item' => '静脉通路建立',
            'nursing_level' => 'LEVEL_2',
            'content' => '留置针穿刺顺利',
            'executed_at' => '2026-11-04 08:30:00',
            'executor_name' => '李护士',
            'exec_status' => 'DONE',
            'source_system' => 'LOCAL',
        ]);

        $data = $this->getJson(self::URI."/{$patient->id}/summary", $this->authHeaders())->json('data');

        $this->assertSame(1, $data['medicationRecords']['total']);
        $medication = $data['medicationRecords']['items'][0];
        $this->assertSame('阿司匹林', $medication['drugName']);
        $this->assertEqualsWithDelta(300.0, $medication['dosage'], 0.001);
        $this->assertSame('DONE', $medication['execStatus']);

        $this->assertSame(1, $data['nursingRecords']['total']);
        $this->assertSame('静脉通路建立', $data['nursingRecords']['items'][0]['nursingItem']);
    }
}

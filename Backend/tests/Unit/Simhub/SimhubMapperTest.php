<?php

namespace Tests\Unit\Simhub;

use App\Services\Simhub\Mapper\EncounterMapper;
use App\Services\Simhub\Mapper\IdCardReadMapper;
use App\Services\Simhub\Mapper\PatientProfileMapper;
use App\Services\Simhub\Mapper\StaffMapper;
use App\Services\Simhub\Support\ExternalGender;
use App\Services\Simhub\Support\SimhubValue;

/**
 * 报文取值与落库映射（接口文档 §2.4 / §2.5 / §2.6 / §3 / §4）。
 */
class SimhubMapperTest extends SimhubTestCase
{
    public function test_external_gender_accepts_numeric_text_and_enum(): void
    {
        $this->assertSame(ExternalGender::MALE, ExternalGender::fromMixed('1'));
        $this->assertSame(ExternalGender::MALE, ExternalGender::fromMixed(1));
        $this->assertSame(ExternalGender::MALE, ExternalGender::fromMixed('M'));
        $this->assertSame(ExternalGender::MALE, ExternalGender::fromMixed('male'));
        $this->assertSame(ExternalGender::MALE, ExternalGender::fromMixed('男'));
        $this->assertSame(ExternalGender::FEMALE, ExternalGender::fromMixed('2'));
        $this->assertSame(ExternalGender::FEMALE, ExternalGender::fromMixed('FEMALE'));
        $this->assertSame(ExternalGender::FEMALE, ExternalGender::fromMixed('女'));
        $this->assertNull(ExternalGender::fromMixed('9'));
        $this->assertNull(ExternalGender::fromMixed(''));
        $this->assertNull(ExternalGender::fromMixed(null));
        $this->assertSame('男', ExternalGender::name('1'));
        $this->assertSame(2, ExternalGender::code('女'));
        $this->assertSame(ExternalGender::UNKNOWN, ExternalGender::canonical(null));
    }

    public function test_simhub_value_parses_datetime_and_ages(): void
    {
        $this->assertSame('2026-11-06 09:20:22', SimhubValue::dateTime('2026-11-06 09:20:22'));
        $this->assertSame('2026-11-06 00:00:00', SimhubValue::dateTime('2026-11-06'));
        $this->assertNull(SimhubValue::dateTime('2026/11/06'));
        $this->assertNull(SimhubValue::dateTime(''));
        $this->assertSame('1993-09-07', SimhubValue::date('1993-09-07 00:00:00'));
        $this->assertSame('1993-09-07', SimhubValue::compactDate('19930907'));
        $this->assertNull(SimhubValue::compactDate('19931307'));
        $this->assertSame(33, SimhubValue::ageYears('33岁'));
        $this->assertSame(2, SimhubValue::ageYears('2岁5月'));
        $this->assertNull(SimhubValue::ageYears('未知'));
        $this->assertSame('0510', SimhubValue::last4('517733199309070510'));
        $this->assertNull(SimhubValue::last4('123'));
    }

    public function test_patient_profile_maps_to_hip_patient_profile(): void
    {
        $row = (new PatientProfileMapper)->toProfileRow($this->profile(), 1, '2026-11-06 09:30:00');

        $this->assertSame(1, $row['org_id']);
        $this->assertSame('示范医院', $row['org_name']);
        $this->assertSame('P000001', $row['patient_id']);
        $this->assertSame('ZY000001', $row['medical_record_no']);
        $this->assertSame('1', $row['gender_code']);
        $this->assertSame('男', $row['gender_name']);
        $this->assertSame('1993-09-07', $row['birth_date']);
        $this->assertSame('33岁', $row['age']);
        $this->assertSame(2, $row['data_version']);
        $this->assertSame(['k' => 'v'], $row['feature_param']);
        $this->assertSame('2026-11-06 09:30:00', $row['synced_at']);
        $this->assertSame($this->profile(), $row['resident_master_index']);
        $this->assertSame([['residentCardNo' => 'C001']], $row['resident_medical_card_infos']);
        $this->assertSame($this->profile(), $row['raw_payload']);
    }

    public function test_patient_profile_maps_to_local_patient_prefill(): void
    {
        $prefill = (new PatientProfileMapper)->toPatientPrefill($this->profile(), 1, '2026-11-06 09:30:00');

        $this->assertSame('P000001', $prefill['hip_patient_id']);
        $this->assertSame('ZY000001', $prefill['medical_record_no']);
        $this->assertSame('张三', $prefill['name']);
        $this->assertSame(ExternalGender::MALE, $prefill['gender']);
        $this->assertSame('1', $prefill['gender_code']);
        $this->assertSame('1993-09-07', $prefill['birth_date']);
        $this->assertSame(33, $prefill['age']);
        $this->assertSame('YEAR', $prefill['age_unit']);
        $this->assertSame('0510', $prefill['id_card_last4']);
        $this->assertSame('13800001111', $prefill['phone']);
        $this->assertSame('李四', $prefill['contact_name']);
        $this->assertSame('13900002222', $prefill['contact_phone']);
        $this->assertSame('FORMAL', $prefill['patient_type']);
        $this->assertSame('HIS', $prefill['source']);
        $this->assertSame('WEIYUAN_HIP', $prefill['source_system']);
        $this->assertSame('P000001', $prefill['source_id']);
        $this->assertSame(1, $prefill['living_status']);
        $this->assertSame('2026-11-06 09:30:00', $prefill['hip_synced_at']);
    }

    public function test_patient_profile_keeps_unknown_gender_and_missing_fields_null(): void
    {
        $prefill = (new PatientProfileMapper)->toPatientPrefill([
            'patientId' => 'P000002',
            'name' => '李四',
            'age' => '未知',
        ], 1);

        $this->assertSame(ExternalGender::UNKNOWN, $prefill['gender']);
        $this->assertNull($prefill['gender_code']);
        $this->assertNull($prefill['age']);
        $this->assertNull($prefill['birth_date']);
        $this->assertNull($prefill['id_card_last4']);
        $this->assertNull($prefill['contact_name']);
    }

    public function test_encounter_maps_diagnosis_and_main_diagnosis(): void
    {
        $row = (new EncounterMapper)->toRow($this->encounter(), 1, '2026-11-06 09:30:00');

        $this->assertSame(880001, $row['healthcare_record_id']);
        $this->assertSame('ZY000001', $row['healthcare_record_no']);
        $this->assertSame('100001', $row['patient_id']);
        $this->assertSame(ExternalGender::FEMALE, $row['gender']);
        $this->assertSame('2', $row['gender_code']);
        $this->assertSame('1993-09-07 00:00:00', $row['birthday']);
        $this->assertSame('高血压、2型糖尿病', $row['diagnosis_name']);
        $this->assertSame('I10,E11', $row['diagnosis_code']);
        $this->assertSame('2型糖尿病', $row['main_diagnosis_name']);
        $this->assertSame('E11', $row['main_diagnosis_code']);
        $this->assertCount(2, $row['diagnosis_list']);
        $this->assertSame([['name' => '李四']], $row['resident_contact_infos']);
        $this->assertSame([], $row['medical_record_data_list']);
        $this->assertSame('2026-11-06 09:30:00', $row['synced_at']);
    }

    public function test_encounter_falls_back_to_flat_diagnosis_fields(): void
    {
        $row = (new EncounterMapper)->toRow([
            'healthcareRecordNo' => 'ZY000002',
            'gender' => '男',
            'diagnosisName' => '急性阑尾炎',
            'mainDiagnosisName' => '急性阑尾炎',
        ], 1);

        $this->assertSame(ExternalGender::MALE, $row['gender']);
        $this->assertSame('男', $row['gender_code']);
        $this->assertSame('急性阑尾炎', $row['diagnosis_name']);
        $this->assertSame('急性阑尾炎', $row['main_diagnosis_name']);
        $this->assertNull($row['diagnosis_list']);
        $this->assertNull($row['resident_contact_infos']);
    }

    public function test_staff_maps_and_marks_non_numeric_staff_id(): void
    {
        $row = (new StaffMapper)->toRow([
            'staffId' => 'S0001',
            'jobNumber' => 'D0001',
            'name' => '王医生',
            'genderCode' => '1',
            'status' => 1,
            'birthDay' => '1980-05-06',
            'personnelDepts' => [['deptId' => 1001]],
            'businessDepts' => [],
            'qualifications' => [['name' => '主任医师']],
        ], 1, '2026-11-06 09:30:00');

        $this->assertSame(0, $row['staff_id']);
        $this->assertSame('D0001', $row['job_number']);
        $this->assertSame('男', $row['gender_name']);
        $this->assertSame('1980-05-06', $row['birth_day']);
        $this->assertSame([['deptId' => 1001]], $row['personnel_depts']);
        $this->assertSame([], $row['business_depts']);
        $this->assertSame([['name' => '主任医师']], $row['qualifications']);
        $this->assertSame('2026-11-06 09:30:00', $row['synced_at']);
    }

    public function test_staff_id_normalization(): void
    {
        $this->assertSame(123, StaffMapper::normalizeStaffId('123'));
        $this->assertSame(123, StaffMapper::normalizeStaffId(123));
        $this->assertSame(45, StaffMapper::normalizeStaffId(' 045 '));
        $this->assertSame(0, StaffMapper::normalizeStaffId('S0001'));
        $this->assertSame(0, StaffMapper::normalizeStaffId(''));
        $this->assertSame(0, StaffMapper::normalizeStaffId(null));
    }

    public function test_id_card_prefill_parses_compact_dates_and_long_term(): void
    {
        $card = $this->idCard();

        $prefill = (new IdCardReadMapper)->toPrefill($card);

        $this->assertSame('张三', $prefill['name']);
        $this->assertSame(ExternalGender::MALE, $prefill['gender']);
        $this->assertSame('男', $prefill['gender_raw']);
        $this->assertSame('1993-09-07', $prefill['birth_date']);
        $this->assertSame('2018-09-07', $prefill['valid_from']);
        $this->assertSame('2038-09-07', $prefill['valid_to']);
        $this->assertNull($prefill['photo']);
        $this->assertSame('ID_CARD', $prefill['card_type']);

        $longTerm = (new IdCardReadMapper)->toPrefill(['validTo' => '长期', 'birthDate' => '19931307']);

        $this->assertSame('长期', $longTerm['valid_to']);
        $this->assertNull($longTerm['birth_date']);
    }

    public function test_id_card_maps_to_ocr_record(): void
    {
        $record = (new IdCardReadMapper)->toOcrRecord(
            $this->idCard(),
            'https://oss.example.com/idcard/1.jpg',
            10,
            7,
            98.50,
        );

        $this->assertSame(10, $record['patient_id']);
        $this->assertSame('ID_CARD', $record['ocr_type']);
        $this->assertSame('https://oss.example.com/idcard/1.jpg', $record['image_url']);
        $this->assertSame(98.5, $record['confidence']);
        $this->assertSame(7, $record['operator_id']);
        $this->assertSame('张三', $record['ocr_result']['name']);
        $this->assertSame($this->idCard(), $record['ocr_result']['raw']);
    }

    /**
     * @return array<string, mixed>
     */
    private function profile(): array
    {
        return [
            'orgId' => 1,
            'org' => '示范医院',
            'patientId' => 'P000001',
            'medicalRecordNo' => 'ZY000001',
            'registerTime' => '2026-11-06 09:00:00',
            'registrantId' => 7,
            'registrant' => '登记员',
            'status' => 1,
            'name' => '张三',
            'namePinyin' => 'ZHANGSAN',
            'genderCode' => '1',
            'birthDate' => '1993-09-07 00:00:00',
            'age' => '33岁',
            'idCardNo' => '517733199309070510',
            'telecom' => '13800001111',
            'address' => '四川省成都市',
            'livingStatus' => 1,
            'dataVersion' => 2,
            'featureParam' => ['k' => 'v'],
            'remark' => '',
            'residentContactInfos' => [
                ['name' => '李四', 'phone' => '13900002222', 'relation' => '配偶'],
            ],
            'residentCardInfos' => [
                ['residentCardNo' => 'C001'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function encounter(): array
    {
        return [
            'orgId' => 1,
            'healthcareRecordId' => '880001',
            'healthcareRecordNo' => 'ZY000001',
            'patientId' => 100001,
            'patientName' => '张三',
            'genderCode' => '2',
            'age' => '33岁',
            'birthday' => '1993-09-07 00:00:00',
            'encounterTime' => '2026-11-06 09:10:00',
            'deptId' => 1001,
            'deptName' => '急诊科',
            'doctorId' => 2001,
            'doctorName' => '王医生',
            'diagnosisList' => [
                ['diagnosisName' => '高血压', 'diagnosisCode' => 'I10', 'isMainDiagnosis' => 0],
                ['diagnosisName' => '2型糖尿病', 'diagnosisCode' => 'E11', 'isMainDiagnosis' => 1],
            ],
            'residentContactInfos' => [['name' => '李四']],
            'medicalRecordDataList' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function idCard(): array
    {
        return [
            'name' => '张三',
            'gender' => '男',
            'nation' => '汉',
            'birthDate' => '19930907',
            'idCardNo' => '517733199309070510',
            'address' => '四川省成都市',
            'issueAuthority' => '成都市公安局',
            'validFrom' => '20180907',
            'validTo' => '20380907',
            'photo' => '',
            'cardType' => 'ID_CARD',
        ];
    }
}

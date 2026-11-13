<?php

namespace App\Services\Simhub\Mapper;

use App\Services\Simhub\Support\ExternalGender;
use App\Services\Simhub\Support\SimhubValue;

/**
 * API-01 职工目录 → hip_staff（接口文档 §4.1）。
 *
 * 已知偏差：public.sql 中 staff_id 仍为 bigint，模拟器给 "S0001" 字符串。
 * 本 Mapper 对非数字 staffId 落 0，业务关联一律使用 job_number，
 * 原始字符串保留在 raw_payload，待表结构调整为 varchar 或新增 staff_code 后替换。
 */
final class StaffMapper
{
    /**
     * @param  array<string, mixed>  $staff
     * @return array<string, mixed>
     */
    public function toRow(array $staff, int $orgId, ?string $syncedAt = null): array
    {
        $genderCode = SimhubValue::string($staff['genderCode'] ?? null);

        return [
            'org_id' => SimhubValue::intOrNull($staff['orgId'] ?? null) ?? $orgId,
            'staff_id' => self::normalizeStaffId($staff['staffId'] ?? null),
            'job_number' => (string) SimhubValue::string($staff['jobNumber'] ?? null),
            'account_no' => SimhubValue::string($staff['accountNo'] ?? null),
            'name' => (string) SimhubValue::string($staff['name'] ?? null),
            'pinyin' => SimhubValue::string($staff['pinyin'] ?? null),
            'pinyin_initials' => SimhubValue::string($staff['pinyinInitials'] ?? null),
            'wbm' => SimhubValue::string($staff['wbm'] ?? null),
            'gender_code' => $genderCode,
            'gender_name' => ExternalGender::name($genderCode),
            'telephone' => SimhubValue::string($staff['telephone'] ?? null),
            'birth_day' => SimhubValue::date($staff['birthDay'] ?? null),
            'marital_status_code' => SimhubValue::string($staff['maritalStatusCode'] ?? null),
            'marital_status_name' => SimhubValue::string($staff['maritalStatusName'] ?? null),
            'nation_code' => SimhubValue::string($staff['nationCode'] ?? null),
            'nation_name' => SimhubValue::string($staff['nationName'] ?? null),
            'photo' => SimhubValue::string($staff['photo'] ?? null),
            'sign' => SimhubValue::string($staff['sign'] ?? null),
            'introduction' => SimhubValue::string($staff['introduction'] ?? null),
            'status' => SimhubValue::intOrNull($staff['status'] ?? null) ?? 1,
            'personnel_dept_id' => SimhubValue::intOrNull($staff['personnelDeptId'] ?? null),
            'personnel_dept_name' => SimhubValue::string($staff['personnelDeptName'] ?? null),
            'business_dept_id' => SimhubValue::intOrNull($staff['businessDeptId'] ?? null),
            'business_dept_name' => SimhubValue::string($staff['businessDeptName'] ?? null),
            'personnel_depts' => $this->arrayOrNull($staff['personnelDepts'] ?? null),
            'business_depts' => $this->arrayOrNull($staff['businessDepts'] ?? null),
            'qualifications' => $this->arrayOrNull($staff['qualifications'] ?? null),
            'raw_payload' => $staff,
            'synced_at' => $syncedAt ?? now()->toDateTimeString(),
        ];
    }

    /**
     * bigint 兼容：纯数字直接转换，非数字（如 S0001）落 0，原始值留在 raw_payload。
     */
    public static function normalizeStaffId(mixed $value): int
    {
        if (is_int($value)) {
            return max(0, $value);
        }

        $text = trim((string) $value);

        if ($text === '' || ! ctype_digit($text)) {
            return 0;
        }

        return (int) $text;
    }

    /**
     * @return array<int|string, mixed>|null
     */
    private function arrayOrNull(mixed $value): ?array
    {
        return is_array($value) ? $value : null;
    }
}

<?php

namespace App\Services\Simhub\Mapper;

use App\Services\Simhub\Support\ExternalGender;
use App\Services\Simhub\Support\SimhubValue;

/**
 * C01 刷证读卡 → 表单预填 / pat_ocr_record（接口文档 §3.3）。
 *
 * 读卡只做表单预填，不直接建档；建档仍由主系统生成 patient_no。
 */
final class IdCardReadMapper
{
    /**
     * 归一为前端预填字段。
     *
     * birthDate / validFrom 是 yyyyMMdd；validTo 可能是「长期」，
     * 不能当日期解析，仅原样展示。
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function toPrefill(array $data): array
    {
        $validTo = SimhubValue::string($data['validTo'] ?? null);

        return [
            'name' => SimhubValue::string($data['name'] ?? null),
            'gender' => ExternalGender::fromMixed($data['gender'] ?? null),
            'gender_raw' => SimhubValue::string($data['gender'] ?? null),
            'nation' => SimhubValue::string($data['nation'] ?? null),
            'birth_date' => SimhubValue::compactDate($data['birthDate'] ?? null),
            'id_card_no' => SimhubValue::string($data['idCardNo'] ?? null),
            'address' => SimhubValue::string($data['address'] ?? null),
            'issue_authority' => SimhubValue::string($data['issueAuthority'] ?? null),
            'valid_from' => SimhubValue::compactDate($data['validFrom'] ?? null),
            'valid_to' => $validTo === '长期' ? '长期' : SimhubValue::compactDate($validTo),
            'photo' => SimhubValue::string($data['photo'] ?? null),
            'card_type' => SimhubValue::string($data['cardType'] ?? null) ?? 'ID_CARD',
        ];
    }

    /**
     * pat_ocr_record 落库行；image_url NOT NULL，由调用方传入证件照地址。
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function toOcrRecord(
        array $data,
        string $imageUrl,
        ?int $patientId = null,
        ?int $operatorId = null,
        float $confidence = 99.00,
    ): array {
        return [
            'patient_id' => $patientId,
            'ocr_type' => 'ID_CARD',
            'image_url' => $imageUrl,
            'ocr_result' => $this->toPrefill($data) + ['raw' => $data],
            'confidence' => $confidence,
            'operator_id' => $operatorId,
        ];
    }
}

<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Models\PatOcrRecord;
use App\Services\EmergencyDispatch\Patient\Ocr\OcrProvider;
use App\Support\Context\RequestContext;
use App\Support\Security\Masker;

/**
 * 证件 OCR 识别（POST /api/v1/ocr/id-card，接口文档 01 §4.4.4）。
 *
 * 识别结果供表单回填，不直接覆盖患者主档；写识别留痕；
 * 证件号脱敏返回，页面不直出原图。
 */
class OcrIdCardService
{
    public function __construct(
        private readonly OcrProvider $provider
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function recognize(string $imageUrl, int|string|null $patientId): array
    {
        $ocr = $this->provider->recognizeIdCard($imageUrl);

        $maskedResult = [
            'name' => $ocr['result']['name'],
            'gender' => $ocr['result']['gender'],
            'idCardNo' => Masker::idCard($ocr['result']['idCardNo']),
            'address' => $ocr['result']['address'],
            'birthDate' => $ocr['result']['birthDate'],
        ];

        $record = PatOcrRecord::query()->create([
            'patient_id' => $patientId !== null ? (int) $patientId : null,
            'ocr_type' => 'ID_CARD',
            'image_url' => $imageUrl,
            'ocr_result' => $maskedResult,
            'confidence' => $ocr['confidence'],
            'operator_id' => RequestContext::userId(),
            'created_at' => now(),
        ]);

        return [
            'id' => (string) $record->id,
            'ocrType' => $record->ocr_type,
            'imageUrl' => $record->image_url,
            'ocrResult' => $maskedResult,
            'confidence' => (float) $record->confidence,
            'createdAt' => $record->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}

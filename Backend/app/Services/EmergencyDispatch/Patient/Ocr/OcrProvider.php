<?php

namespace App\Services\EmergencyDispatch\Patient\Ocr;

/**
 * 证件 OCR 识别引擎接口。
 *
 * 与具体引擎解耦：当前用模拟实现（MockIdCardOcrProvider），
 * 后续接入真实 OCR 服务只需在 AppServiceProvider 换绑定。
 */
interface OcrProvider
{
    /**
     * 识别身份证照片。
     *
     * @return array{
     *     result: array{name: string, gender: string, idCardNo: string, address: string, birthDate: string},
     *     confidence: float
     * }
     */
    public function recognizeIdCard(string $imageUrl): array;
}

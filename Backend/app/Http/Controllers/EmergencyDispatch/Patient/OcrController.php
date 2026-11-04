<?php

namespace App\Http\Controllers\EmergencyDispatch\Patient;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmergencyDispatch\Patient\OcrIdCardRequest;
use App\Services\EmergencyDispatch\Patient\OcrIdCardService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 证件 OCR 识别（POST /api/v1/ocr/id-card，接口文档 01 §4.4.4）。
 */
class OcrController extends Controller
{
    public function __construct(
        private readonly OcrIdCardService $ocrService
    ) {}

    public function idCard(OcrIdCardRequest $request): JsonResponse
    {
        return Result::success('识别成功', $this->ocrService->recognize(
            $request->input('imageUrl'),
            $request->input('patientId')
        ));
    }
}

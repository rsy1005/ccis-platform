<?php

namespace App\Http\Controllers\Upload;

use App\Http\Controllers\Controller;
use App\Http\Requests\Upload\IdCardImageUploadRequest;
use App\Services\Upload\IdCardImageUploadService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 文件上传（POST /api/v1/uploads/id-card）。
 *
 * 返回 imageUrl 直接作为证件 OCR 识别（4.4.4）的 imageUrl 请求参数。
 */
class UploadController extends Controller
{
    public function __construct(
        private readonly IdCardImageUploadService $service
    ) {}

    public function store(IdCardImageUploadRequest $request): JsonResponse
    {
        return Result::success('上传成功', $this->service->store($request->file('file')));
    }
}

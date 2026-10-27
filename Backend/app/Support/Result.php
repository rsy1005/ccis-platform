<?php

namespace App\Support;

use App\Enums\ResponseCode;
use Illuminate\Http\JsonResponse;

/**
 * 统一响应类（后端代码开发规则手册 五、异常处理与报错规范）。
 *
 * 所有接口必须通过 Result 返回数据，结构固定为：
 * code / msg / data / success / trace_id。
 */
class Result
{
    /**
     * 成功响应。
     */
    public static function success(
        string $msg = '成功',
        mixed $data = null,
        int $status = 200
    ): JsonResponse {
        return response()->json([
            'code' => ResponseCode::SUCCESS->value,
            'msg' => $msg,
            'data' => $data,
            'success' => true,
            'trace_id' => request()->attributes->get('trace_id'),
        ], $status);
    }

    /**
     * 失败响应。
     *
     * 未显式指定 HTTP 状态时，按响应码枚举的默认映射返回。
     */
    public static function error(
        ResponseCode $code,
        ?string $msg = null,
        mixed $data = null,
        ?int $status = null
    ): JsonResponse {
        return response()->json([
            'code' => $code->value,
            'msg' => $msg ?? $code->msg(),
            'data' => $data,
            'success' => false,
            'trace_id' => request()->attributes->get('trace_id'),
        ], $status ?? $code->httpStatus());
    }
}

<?php

namespace App\Services\Simhub\Http;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;

/**
 * 模拟器错误码 → 主系统业务码（接口文档 §7.1）。
 *
 * 区分要点：
 *   - 601/602 是调用方问题，绝不重试；
 *   - 404 是业务正常结果（患者不存在），不按故障告警；
 *   - 401 先换 token 重试一次，仍失败才映射为 50008；
 *   - 500/超时按 503 返回。
 */
final class SimhubErrorMapper
{
    public static function exception(int $simhubCode, string $message = '', string $apiNo = ''): BusinessException
    {
        [$codeEnum, $httpStatus] = match ($simhubCode) {
            401 => [ResponseCode::THIRD_PARTY_TIMEOUT, 503],
            404 => [ResponseCode::DATA_NOT_FOUND, 404],
            601, 602 => [ResponseCode::PARAM_ERROR, 422],
            415 => [ResponseCode::BUSINESS_ERROR, 400],
            default => [ResponseCode::THIRD_PARTY_TIMEOUT, 503],
        };

        $text = trim($message);

        if ($text === '') {
            $text = $apiNo === ''
                ? $codeEnum->msg()
                : $apiNo.' '.$codeEnum->msg();
        }

        return new BusinessException($text, $codeEnum, null, $httpStatus);
    }
}

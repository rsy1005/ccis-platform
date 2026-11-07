<?php

namespace App\Services\SimHub;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;

/**
 * 模拟器错误码 → 主系统业务码（主系统调用模拟器接口文档 §7.1）。
 *
 * 601/602 是调用方参数问题，不重试；404 是业务正常结果；
 * 鉴权失败与 5xx/超时统一按外部平台不可用处理，避免把上游故障透成 500。
 */
final class SimHubErrorMapper
{
    public static function toException(int $code, int $httpStatus): BusinessException
    {
        if ($code === 401 || $httpStatus === 401) {
            return new BusinessException('模拟器鉴权失败，请稍后重试', ResponseCode::THIRD_PARTY_TIMEOUT, null, 503);
        }

        if ($code === 404 || $httpStatus === 404) {
            return new BusinessException('模拟器对象不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        if ($code === 601 || $code === 602) {
            return new BusinessException('模拟器参数校验失败', ResponseCode::PARAM_ERROR, null, 422);
        }

        if ($code === 415) {
            return new BusinessException('模拟器接口结构版本不支持', ResponseCode::BUSINESS_ERROR, null, 400);
        }

        if ($code === 500 || $httpStatus >= 500) {
            return new BusinessException('模拟器服务暂不可用，请稍后重试', ResponseCode::THIRD_PARTY_TIMEOUT, null, 503);
        }

        return new BusinessException('模拟器服务暂不可用，请稍后重试', ResponseCode::THIRD_PARTY_TIMEOUT, null, 503);
    }
}

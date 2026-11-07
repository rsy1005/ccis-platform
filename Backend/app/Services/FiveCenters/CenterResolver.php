<?php

namespace App\Services\FiveCenters;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CtrCenter;

/**
 * 中心编码 → 中心主档解析（接口文档 02 §4.5）。
 *
 * 中心概览 / 在管患者 / 接收会诊三个接口都以 center_code 为入口，
 * 统一在此按 center_code 取中心；中心不存在按数据不存在（404）报错。
 */
class CenterResolver
{
    public function resolve(string $code): CtrCenter
    {
        $center = CtrCenter::query()->where('center_code', $code)->first();

        if ($center === null) {
            throw new BusinessException(
                '中心不存在',
                ResponseCode::DATA_NOT_FOUND,
                null,
                ResponseCode::DATA_NOT_FOUND->httpStatus()
            );
        }

        return $center;
    }
}
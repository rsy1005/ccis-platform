<?php

namespace App\Models\Concerns;

use DateTimeInterface;

/**
 * 统一 JSON 时间序列化格式（接口文档总览 §2：时间统一 YYYY-MM-DD HH:MM:SS）。
 *
 * 所有模型统一引入本 Trait（基础模型 App\Models\Model 与 User 均已引入），
 * 禁止单个模型改用其他时间格式。
 */
trait SerializesDates
{
    /**
     * 模型序列化为数组/JSON 时的时间格式。
     */
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}

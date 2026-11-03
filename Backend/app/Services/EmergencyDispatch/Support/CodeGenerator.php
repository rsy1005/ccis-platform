<?php

namespace App\Services\EmergencyDispatch\Support;

/**
 * 业务编号生成（事件号/任务号/患者号/登记单号）。
 *
 * 编号规则：前缀 + 秒级时间 + 4 位随机数。
 * 唯一性最终由数据库唯一索引保证（uk_ems_event_no 等）。
 */
final class CodeGenerator
{
    public static function eventNo(): string
    {
        return self::make('EVT');
    }

    public static function taskNo(): string
    {
        return self::make('TSK');
    }

    public static function patientNo(): string
    {
        return self::make('PAT');
    }

    public static function registrationNo(): string
    {
        return self::make('REG');
    }

    private static function make(string $prefix): string
    {
        return $prefix.now()->format('YmdHis').str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }
}

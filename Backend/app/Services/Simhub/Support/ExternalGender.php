<?php

namespace App\Services\Simhub\Support;

/**
 * 性别统一入口（接口文档 §2.6）。
 *
 * 同一个人在不同接口有四种写法：
 *   - API-04 / API-01：数字码字符串 "1" / "2"；
 *   - C01：中文 "男" / "女"；
 *   - T-05：英文枚举 "MALE" / "FEMALE"。
 *
 * 落库口径：gender_code 存原始码，gender 存 Canonical 枚举；
 * 业务判断只认 Canonical 枚举，不用中文名做条件。
 */
final class ExternalGender
{
    public const MALE = 'MALE';

    public const FEMALE = 'FEMALE';

    public const UNKNOWN = 'UNKNOWN';

    public static function fromMixed(mixed $value): ?string
    {
        $raw = SimhubValue::string($value);

        if ($raw === null) {
            return null;
        }

        return match (strtoupper($raw)) {
            '1', 'M', 'MALE', '男' => self::MALE,
            '2', 'F', 'FEMALE', '女' => self::FEMALE,
            default => null,
        };
    }

    /**
     * 中文名，用于 hip_* 镜像表的 gender_name 列。
     */
    public static function name(mixed $value): ?string
    {
        return match (self::fromMixed($value)) {
            self::MALE => '男',
            self::FEMALE => '女',
            default => null,
        };
    }

    /**
     * 数字码，用于 pat_patient.gender_code 等本地字段。
     */
    public static function code(mixed $value): ?int
    {
        return match (self::fromMixed($value)) {
            self::MALE => 1,
            self::FEMALE => 2,
            default => null,
        };
    }

    /**
     * Canonical 枚举；无法识别时回退 UNKNOWN，供 NOT NULL 的本地字段使用。
     */
    public static function canonical(mixed $value): string
    {
        return self::fromMixed($value) ?? self::UNKNOWN;
    }
}

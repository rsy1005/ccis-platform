<?php

namespace App\Support\Security;

use Illuminate\Support\Str;

/**
 * 展示脱敏（接口文档：手机号、证件号列表脱敏返回）。
 *
 * 原则：只用于**展示层**。需要完整值做业务判断时取原字段，
 * 不要把脱敏结果回写数据库（脱敏是不可逆的）。
 */
final class Masker
{
    /**
     * 手机号：138****8000。
     */
    public static function phone(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return $value;
        }

        if (strlen($value) < 7) {
            return str_repeat('*', strlen($value));
        }

        return substr($value, 0, 3).'****'.substr($value, -4);
    }

    /**
     * 身份证号：110101********1234（保留前 6 后 4）。
     */
    public static function idCard(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return $value;
        }

        $length = strlen($value);

        if ($length <= 10) {
            return str_repeat('*', $length);
        }

        return substr($value, 0, 6).str_repeat('*', $length - 10).substr($value, -4);
    }

    /**
     * 姓名：张三 → 张*；欧阳修 → 欧**。
     */
    public static function name(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return $value;
        }

        $length = mb_strlen($value);

        return mb_substr($value, 0, 1).str_repeat('*', max(1, $length - 1));
    }

    /**
     * 邮箱：zhangsan@x.com → zh***@x.com。
     */
    public static function email(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || ! str_contains($value, '@')) {
            return $value;
        }

        [$local, $domain] = explode('@', $value, 2);

        return Str::substr($local, 0, 2).'***@'.$domain;
    }

    /**
     * 银行卡/账号：仅保留后 4 位。
     */
    public static function bankCard(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return $value;
        }

        if (strlen($value) <= 4) {
            return str_repeat('*', strlen($value));
        }

        return str_repeat('*', strlen($value) - 4).substr($value, -4);
    }

    /**
     * 按字段映射递归脱敏。
     *
     * @param  array<array-key, mixed>  $data
     * @param  array<string, string>  $map  字段名 => 脱敏方法（phone/idCard/name/email/bankCard）
     * @return array<array-key, mixed>
     */
    public static function array(array $data, array $map): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::array($value, $map);

                continue;
            }

            $method = $map[$key] ?? null;

            if ($method !== null && is_string($value) && method_exists(self::class, $method)) {
                $data[$key] = self::$method($value);
            }
        }

        return $data;
    }
}

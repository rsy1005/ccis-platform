<?php

namespace App\Support\Security;

/**
 * 敏感字段剔除（日志、审计摘要、异常上下文统一走这里）。
 *
 * 后端手册二、4：不记录 password / token / 身份证等敏感信息。
 * 这里按**键名**判断，不做内容识别——内容识别既慢又容易漏。
 */
final class SensitiveData
{
    /** 完整键名命中 */
    private const EXACT_KEYS = [
        'password',
        'password_confirmation',
        'old_password',
        'new_password',
        'token',
        'access_token',
        'refresh_token',
        'authorization',
        'credential',
        'credentials',
        'secret',
        'jwt',
        'id_card',
        'idcard',
        'id_number',
        'idnumber',
        'id_card_no',
        'idcardno',
        'idcardnumber',
    ];

    /** 键名后缀命中（camelCase 与 snake_case 都覆盖） */
    private const SUFFIXES = [
        'password',
        'token',
        'secret',
        'credential',
        'credentials',
    ];

    /**
     * 递归把敏感字段值替换为 ***。
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public static function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            // 敏感键整体剔除：credentials、password 这类字段无论值是字符串还是对象都不该外泄
            if (is_string($key) && self::isSensitive($key)) {
                $data[$key] = '***';

                continue;
            }

            if (is_array($value)) {
                $data[$key] = self::redact($value);
            }
        }

        return $data;
    }

    public static function isSensitive(string $key): bool
    {
        $normalized = strtolower($key);

        if (in_array($normalized, self::EXACT_KEYS, true)) {
            return true;
        }

        $compact = str_replace(['_', '-'], '', $normalized);

        foreach (self::SUFFIXES as $suffix) {
            if (str_ends_with($compact, $suffix)) {
                return true;
            }
        }

        return false;
    }
}

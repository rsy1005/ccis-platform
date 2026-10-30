<?php

namespace App\Support\Storage;

use DateTimeInterface;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * 对象存储 Key 生成（sys_file.storage_key）。
 *
 * 约定：`{业务类型}/{yyyyMM}/{uuid}.{ext}`
 *   - 不用原始文件名：避免中文、空格、路径穿越与重名覆盖；
 *   - 按业务类型分目录，便于按类型做生命周期与权限；
 *   - 按月分目录，避免单目录对象过多。
 */
final class StorageKey
{
    /**
     * @param  string  $bizType  sys_file.biz_type，如 CONSULT_AUDIO / ID_CARD
     * @param  string  $extension  扩展名，可带点
     */
    public static function make(string $bizType, string $extension, ?DateTimeInterface $at = null): string
    {
        $directory = self::normalizeBizType($bizType);
        $extension = self::normalizeExtension($extension);
        $month = ($at ?? now())->format('Ym');

        return sprintf('%s/%s/%s.%s', $directory, $month, (string) Str::uuid(), $extension);
    }

    /**
     * 从原始文件名取扩展名（仅取后缀，不保留原文件名）。
     */
    public static function extensionOf(string $originalName): string
    {
        return self::normalizeExtension(pathinfo($originalName, PATHINFO_EXTENSION));
    }

    /**
     * 业务类型只允许大写字母、数字与下划线，防止拼出 ../ 之类的路径。
     */
    private static function normalizeBizType(string $bizType): string
    {
        $bizType = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', $bizType) ?? '');

        if ($bizType === '') {
            throw new InvalidArgumentException('文件业务类型不能为空');
        }

        return $bizType;
    }

    private static function normalizeExtension(string $extension): string
    {
        $extension = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $extension) ?? '');

        if ($extension === '') {
            throw new InvalidArgumentException('文件扩展名不能为空');
        }

        return $extension;
    }
}

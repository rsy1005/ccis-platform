<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 文件主档（sys_file）。
 *
 * 上传的物理文件统一落 OSS 并在此登记；业务侧引用通过
 * sys_attachment（biz_type + biz_id + file_id）关联，不在业务表存 URL 数组。
 */
class SysFile extends Model
{
    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $table = 'sys_file';

    protected $fillable = [
        'biz_type',
        'storage_key',
        'url',
        'original_name',
        'size_bytes',
        'content_type',
        'uploader_id',
        'org_id',
        'created_at',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'uploader_id' => 'integer',
        'org_id' => 'integer',
        'created_at' => 'datetime',
    ];
}

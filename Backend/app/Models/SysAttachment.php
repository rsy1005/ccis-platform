<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 业务附件（sys_attachment）。
 *
 * 本模块用 biz_type=WRN_ACTION、biz_id=预警 id 归集处置附件；只存 URL，不代理文件。
 */
class SysAttachment extends Model
{
    use SoftDeletes;

    public $timestamps = false;

    protected $table = 'sys_attachment';

    protected $fillable = [
        'biz_type',
        'biz_id',
        'file_id',
        'url',
        'name',
        'file_type',
        'size_bytes',
        'remark',
        'uploader_id',
        'uploader_name',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'size_bytes' => 'integer',
    ];
}

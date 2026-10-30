<?php

namespace App\Models;

/**
 * 操作日志（sys_operation_log）。
 *
 * 只追加不修改：表内没有 updated_at，也不提供更新入口。
 * 写入口统一在 App\Services\Audit\OperationLogService。
 */
class SysOperationLog extends Model
{
    protected $table = 'sys_operation_log';

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'trace_id',
        'user_id',
        'username',
        'module',
        'action',
        'method',
        'path',
        'request_summary',
        'result',
        'http_status',
        'error_code',
        'error_message',
        'duration_ms',
        'ip',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'request_summary' => 'array',
        'http_status' => 'integer',
        'duration_ms' => 'integer',
        'created_at' => 'datetime',
    ];
}

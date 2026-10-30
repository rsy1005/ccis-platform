<?php

namespace App\Models;

/**
 * 登录日志（sys_login_log）。
 *
 * 覆盖 LOGIN / LOGOUT / REFRESH_TOKEN / RESET_PASSWORD 四类事件；
 * 账号不存在时 user_id 为空，但 login_name 仍留快照，便于排查撞库。
 */
class SysLoginLog extends Model
{
    protected $table = 'sys_login_log';

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'login_name',
        'event',
        'result',
        'fail_reason',
        'ip',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];
}

<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Model;

/**
 * 刷新令牌（sys_refresh_token）。
 *
 * 一次性轮换：使用后置 revoked_at，并指向替换它的新令牌（replaced_by_id），
 * 便于排查令牌盗用；库里只存 sha256 哈希，不存明文。
 */
class SysRefreshToken extends Model
{
    use ApiSerializes;

    protected $table = 'sys_refresh_token';

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'token_hash',
        'expires_at',
        'revoked_at',
        'replaced_by_id',
        'created_ip',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
        'created_at' => 'datetime',
    ];
}

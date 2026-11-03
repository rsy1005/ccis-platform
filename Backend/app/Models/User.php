<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

/**
 * 系统用户（sys_user）。
 *
 * 业务接口统一 JWT 鉴权（接口文档总览 §2：Authorization: Bearer <JWT>），
 * 因此实现 JWTSubject；刷新令牌（sys_refresh_token）随登录模块落地。
 */
class User extends Authenticatable implements JWTSubject
{
    use ApiSerializes, HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'sys_user';

    /**
     * 系统用户表（02_sys.sql sys_user）；登录模块落地时按需扩展。
     */
    protected $table = 'sys_user';

    /**
     * JWT 标识：subject 取用户主键。
     */
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * JWT 自定义声明：登录模块落地时按需补充（如 roleCodes、orgId）。
     *
     * @return array<string, mixed>
     */
    public function getJWTCustomClaims(): array
    {
        return [];
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'login_name',
        'password_hash',
        'name',
        'phone',
        'email',
        'gender',
        'org_id',
        'dept_id',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'last_login_at' => 'datetime',
        'hip_synced_at' => 'datetime',
    ];

    /**
     * sys_user 的口令列是 password_hash，认证时取此列。
     */
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }
}

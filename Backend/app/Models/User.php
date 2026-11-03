<?php

namespace App\Models;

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

    /**
     * 系统用户表（02_sys.sql sys_user）；deleted_at 为软删除，软删账号不能登录。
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
     * 密码列名：本项目存 password_hash，不是框架默认的 password。
     */
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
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
        'job_title',
        'occupation',
        'org_id',
        'dept_id',
        'work_area',
        'default_route',
        'status',
        'employment_status',
        'last_login_at',
        'created_by',
        'updated_by',
    ];

    /**
     * 角色（spatie 多态 pivot：sys_user_role，model_type 恒为 user）。
     */
    public function roles()
    {
        return $this->belongsToMany(
            SysRole::class,
            'sys_user_role',
            'user_id',
            'role_id'
        )->wherePivot('model_type', 'user');
    }

    /** 所属机构（org_organization） */
    public function org()
    {
        return $this->belongsTo(OrgOrganization::class, 'org_id');
    }

    /** 所属科室（org_department） */
    public function dept()
    {
        return $this->belongsTo(OrgDepartment::class, 'dept_id');
    }

    /** 刷新令牌（sys_refresh_token） */
    public function refreshTokens()
    {
        return $this->hasMany(SysRefreshToken::class, 'user_id');
    }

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
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
    ];

    /**
     * sys_user 的口令列是 password_hash，认证时取此列。
     */
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }
}

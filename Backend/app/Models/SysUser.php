<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 系统用户（sys_user）。
 *
 * spatie-permission 用多态 pivot（sys_user_role），
 * model_type 固定 'user'，故不通过 trait 引 Role 关系，
 * 而是显式定义 roles()。
 */
class SysUser extends Model
{
    use SoftDeletes;

    protected $table = 'sys_user';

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

    protected $hidden = [
        'password_hash',
    ];

    /** 角色（spatie 多态 pivot：sys_user_role） */
    public function roles()
    {
        return $this->belongsToMany(
            SysRole::class,
            'sys_user_role',
            'user_id',
            'role_id'
        )->wherePivot('model_type', 'user');
    }

    /** 所属机构 */
    public function org()
    {
        return $this->belongsTo(OrgOrganization::class, 'org_id');
    }

    /** 所属科室 */
    public function dept()
    {
        return $this->belongsTo(OrgOrganization::class, 'dept_id');
    }

    /** 刷新令牌 */
    public function refreshTokens()
    {
        return $this->hasMany(SysRefreshToken::class, 'user_id');
    }
}

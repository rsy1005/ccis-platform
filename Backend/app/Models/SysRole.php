<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 角色（sys_role）。
 *
 * spatie 风格：name 为角色编码，display_name 为展示名称。
 */
class SysRole extends Model
{
    use SoftDeletes;

    protected $table = 'sys_role';

    protected $fillable = [
        'name',
        'display_name',
        'description',
        'sort_no',
        'status',
        'guard_name',
        'created_by',
        'updated_by',
    ];

    /**
     * 角色已分配的页面权限（sys_role_page）。
     */
    public function permissions()
    {
        return $this->belongsToMany(
            SysPermissionPage::class,
            'sys_role_page',
            'role_id',
            'permission_id'
        );
    }

    /**
     * 该角色下的用户（spatie 多态 pivot：sys_user_role，model_type 恒为 user）。
     */
    public function users()
    {
        return $this->belongsToMany(
            User::class,
            'sys_user_role',
            'role_id',
            'user_id'
        )->wherePivot('model_type', 'user');
    }
}

<?php

namespace App\Models;

/**
 * 页面权限目录（sys_permission_page）。
 *
 * name 为权限编码（模块:资源），display_name 为展示名称；
 * 权限点为系统预置字典，业务侧只读引用，不开放新增与删除。
 */
class SysPermissionPage extends Model
{
    protected $table = 'sys_permission_page';

    protected $fillable = [
        'name',
        'display_name',
        'module',
        'route_path',
        'sort_no',
        'visible',
        'guard_name',
    ];

    protected $casts = [
        'sort_no' => 'integer',
        'visible' => 'boolean',
    ];
}

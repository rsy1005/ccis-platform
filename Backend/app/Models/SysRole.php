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
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 专家档案（expert，见 public.sql）。
 *
 * status：1 在册 / 0 停用；work_status：FREE 空闲 / BUSY 繁忙；
 * sys_user_id 指向一一对应的登录账号（sys_user）。
 */
class SysExpert extends Model
{
    use SoftDeletes;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DISABLED = 0;

    protected $table = 'expert';

    protected $fillable = [
        'name',
        'phone',
        'title',
        'dept',
        'hospital',
        'specialty',
        'province',
        'city',
        'district',
        'nationality',
        'email',
        'remark',
        'status',
        'work_status',
        'sys_user_id',
        'org_id',
        'dept_id',
        'version',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'status' => 'integer',
        'version' => 'integer',
    ];

    /**
     * 关联登录账号。
     */
    public function account()
    {
        return $this->belongsTo(User::class, 'sys_user_id');
    }
}

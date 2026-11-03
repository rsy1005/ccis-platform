<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 值班队列配置（sys_duty_queue）。
 *
 * 会诊未指定专家时按 org + dept + source 路由到本表；
 * 兜底联系人 = 值班医生：只存 fallback_doctor_id，姓名电话实时取 sys_user。
 */
class SysDutyQueue extends Model
{
    use ApiSerializes;
    use SoftDeletes;

    protected $table = 'sys_duty_queue';

    protected $fillable = [
        'name',
        'org_id',
        'dept_id',
        'source',
        'confirm_limit_minutes',
        'fallback_doctor_id',
        'admin_user_ids',
        'enabled',
    ];

    protected $casts = [
        'admin_user_ids' => 'array',
        'confirm_limit_minutes' => 'integer',
        'enabled' => 'boolean',
    ];

    public function shifts(): HasMany
    {
        return $this->hasMany(SysDutyShift::class, 'queue_id');
    }

    /**
     * 启用中的队列。
     */
    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('enabled', true);
    }
}

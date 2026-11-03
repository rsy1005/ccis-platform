<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * 值班班次与当班人员（sys_duty_shift）。
 *
 * user_ids 为当班人员 ID 数组；兜底医生未配置时取该时刻当班人员第一人。
 */
class SysDutyShift extends Model
{
    use ApiSerializes;

    public $timestamps = false;

    protected $table = 'sys_duty_shift';

    protected $fillable = [
        'queue_id',
        'shift_type',
        'start_at',
        'end_at',
        'user_ids',
    ];

    protected $casts = [
        'user_ids' => 'array',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    /**
     * 覆盖给定时刻的班次。
     */
    public function scopeOnDutyAt(Builder $query, $moment): Builder
    {
        return $query->where('start_at', '<=', $moment)->where('end_at', '>=', $moment);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 班组排班（ems_ambulance_shift）。
 *
 * 排班由外部（120/车队系统）维护，本系统只读；班组成员快照存 biz_crew_member。
 * 该表无 deleted_at / updated_at，不做软删除。
 */
class AmbulanceShift extends Model
{
    protected $table = 'ems_ambulance_shift';

    protected $fillable = [
        'ambulance_id',
        'shift_date',
        'shift_type',
        'start_at',
        'end_at',
    ];

    protected $casts = [
        'shift_date' => 'date',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    /**
     * 当前当班班次：排班日期为今日且覆盖当前时刻。
     */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query
            ->whereDate('shift_date', now()->toDateString())
            ->where('start_at', '<=', now())
            ->where('end_at', '>=', now());
    }

    public function crew(): HasMany
    {
        return $this->hasMany(BizCrewMember::class, 'owner_id')
            ->where('owner_type', BizCrewMember::OWNER_AMBULANCE_SHIFT);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 调度任务（ems_dispatch_task）。
 *
 * ext_task_no 是 120 推送的幂等键；source=EXT_120 的地址、呼叫时间等字段
 * 不允许在本系统修改，否则下次同步会被覆盖。
 */
class EmsDispatchTask extends Model
{
    use SoftDeletes;

    /**
     * 终态集合：处于这些状态的任务不再视为「当前未完结调度任务」。
     */
    public const TERMINAL_STATUSES = ['COMPLETED', 'CANCELLED'];

    protected $table = 'ems_dispatch_task';

    protected $fillable = [
        'task_no',
        'ext_task_no',
        'source',
        'event_id',
        'patient_id',
        'org_id',
        'ambulance_id',
        'status',
        'call_time',
        'address',
        'longitude',
        'latitude',
        'dispatcher_id',
        'accepted_at',
        'dispatched_at',
        'scene_arrived_at',
        'transport_started_at',
        'hospital_arrived_at',
        'completed_at',
        'ext_payload',
        'synced_at',
        'sync_status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'call_time' => 'datetime',
        'accepted_at' => 'datetime',
        'dispatched_at' => 'datetime',
        'scene_arrived_at' => 'datetime',
        'transport_started_at' => 'datetime',
        'hospital_arrived_at' => 'datetime',
        'completed_at' => 'datetime',
        'synced_at' => 'datetime',
        'ext_payload' => 'array',
        'deleted_at' => 'datetime',
        'longitude' => 'float',
        'latitude' => 'float',
        'event_id' => 'integer',
        'patient_id' => 'integer',
        'org_id' => 'integer',
        'ambulance_id' => 'integer',
        'dispatcher_id' => 'integer',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(EmsEvent::class, 'event_id', 'id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatPatient::class, 'patient_id', 'id');
    }

    public function ambulance(): BelongsTo
    {
        return $this->belongsTo(EmsAmbulance::class, 'ambulance_id', 'id');
    }

    public function nodes(): HasMany
    {
        return $this->hasMany(EmsDispatchNode::class, 'task_id', 'id')->orderBy('occurred_at');
    }

    /**
     * 执行人员：biz_crew_member 是共享人员快照，按 owner_type 区分业务类型。
     */
    public function crew(): HasMany
    {
        return $this->hasMany(BizCrewMember::class, 'owner_id', 'id')
            ->where('owner_type', BizCrewMember::OWNER_DISPATCH_TASK)
            ->orderBy('sort_no');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 调度任务（ems_dispatch_task）。
 *
 * 车辆监控模块只按「当前未完结任务」读取任务摘要，不在此模块写任务。
 */
class DispatchTask extends Model
{
    use SoftDeletes;

    protected $table = 'ems_dispatch_task';

    /**
     * 终态集合：处于这些状态的任务不再视为「当前未完结调度任务」。
     * 状态取值以《华西项目-数据库表结构 V0.2》ems_dispatch_task.status 为准。
     */
    public const TERMINAL_STATUSES = ['COMPLETED', 'CANCELLED'];

    protected $fillable = [
        'task_no',
        'ambulance_id',
        'event_id',
        'status',
    ];

    protected $casts = [
        'ambulance_id' => 'integer',
        'event_id' => 'integer',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Ambulance::class, 'ambulance_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }
}

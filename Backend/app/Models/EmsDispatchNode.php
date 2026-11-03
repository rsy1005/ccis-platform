<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 调度节点（ems_dispatch_node）。
 *
 * (task_id, node) 唯一，节点写入统一走 firstOrCreate，重复动作不会产生重复节点。
 */
class EmsDispatchNode extends Model
{
    protected $table = 'ems_dispatch_node';

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'task_id',
        'node',
        'occurred_at',
        'operator_id',
        'operator_name',
        'remark',
        'created_at',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'created_at' => 'datetime',
        'task_id' => 'integer',
        'operator_id' => 'integer',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(EmsDispatchTask::class, 'task_id', 'id');
    }
}

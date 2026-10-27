<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 来源观察事实。
 *
 * 只保存"来源说了什么"，不改写患者当前值，也不触碰正式临床状态。
 */
class SourceObservation extends Model
{
    protected $table = 'source_observation';

    protected $fillable = [
        'county_id',
        'source_system_id',
        'inbox_id',
        'patient_ref',
        'device_ref',
        'object_type',
        'code',
        'name',
        'value',
        'unit',
        'ref_range',
        'critical',
        'missing_reason',
        'stale',
        'collected_at',
    ];

    protected $casts = [
        'value' => 'decimal:4',
        'critical' => 'boolean',
        'stale' => 'boolean',
        'collected_at' => 'datetime',
    ];

    public function inbox(): BelongsTo
    {
        return $this->belongsTo(InboxMessage::class, 'inbox_id');
    }

    /** 该观察项是否为"未知值"（用缺失原因表达，而不是 0） */
    public function isMissing(): bool
    {
        return $this->missing_reason !== null && $this->missing_reason !== '';
    }
}

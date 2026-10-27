<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 接入消息主账。
 *
 * 每条外部报文在这里留一行，唯一键（source_system_id + envelope_id）
 * 就是幂等性的物理保证。
 */
class InboxMessage extends Model
{
    protected $table = 'inbox_message';

    /** 已可靠接收、等待处理 */
    public const STAGE_RECEIVED = 'RECEIVED';

    /** 已完成业务应用 */
    public const STAGE_APPLIED = 'APPLIED';

    protected $fillable = [
        'envelope_id',
        'source_system_id',
        // 县域归属在接收时固化：来源注册可能变更，历史消息的归属不应跟着变
        'county_id',
        'source_message_id',
        'contract_id',
        'event_type',
        'payload_schema_version',
        'payload_digest',
        'payload',
        'stage',
        'occurred_at',
        'collected_at',
        'received_at',
        'recorded_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'occurred_at' => 'datetime',
        'collected_at' => 'datetime',
        'received_at' => 'datetime',
        'recorded_at' => 'datetime',
    ];

    public function observations(): HasMany
    {
        return $this->hasMany(SourceObservation::class, 'inbox_id');
    }
}

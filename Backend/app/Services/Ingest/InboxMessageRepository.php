<?php

namespace App\Services\Ingest;

use App\Models\InboxMessage;
use App\Models\SourceRegistry;

/**
 * 接入消息主账的数据访问。
 *
 * 只做查询与写入，不做幂等判断、不计算摘要——
 * 这些属于业务逻辑，留在 IngestService。
 */
class InboxMessageRepository
{
    /**
     * 按幂等键（来源系统 + 信封标识）查既有消息。
     */
    public function findByEnvelope(string $sourceSystemId, string $envelopeId): ?InboxMessage
    {
        return InboxMessage::query()
            ->where('source_system_id', $sourceSystemId)
            ->where('envelope_id', $envelopeId)
            ->first();
    }

    /**
     * 落接入消息主账，初始阶段为 RECEIVED。
     *
     * 唯一约束冲突由数据库兜底，调用方捕获 QueryException 后读回既有行。
     */
    public function store(array $env, SourceRegistry $source, string $digest): InboxMessage
    {
        return InboxMessage::create([
            'envelope_id' => $env['envelopeId'],
            'source_system_id' => $source->source_system_id,
            // 县域归属在接收时固化：来源注册可能变更，历史消息的归属不应跟着变
            'county_id' => $source->county_id,
            'source_message_id' => $env['source']['sourceMessageId'] ?? null,
            'contract_id' => $source->contract_id,
            'event_type' => $env['eventType'],
            'payload_schema_version' => $env['payloadSchemaVersion'],
            'payload_digest' => $digest,
            'payload' => $env['payload'],
            'stage' => InboxMessage::STAGE_RECEIVED,
            'occurred_at' => $env['occurredAt'] ?? null,
            'collected_at' => $env['collectedAt'] ?? null,
            'received_at' => now(),
        ]);
    }
}

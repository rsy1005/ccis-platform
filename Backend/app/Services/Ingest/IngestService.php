<?php

namespace App\Services\Ingest;

use App\Jobs\ApplyIngestJob;
use App\Models\InboxMessage;
use App\Models\SourceRegistry;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

/**
 * 接收阶段（基线详细设计 §7.2 / §24.3）。
 *
 * 处理顺序：
 *   鉴权与来源范围 → 校验支持的结构 → 保存受控证据 → 规范化/摘要
 *   → 计算稳定业务身份 → 插入或锁定主账
 *
 * 「应用」（字段语义校验 + 写观察事实）不在这里做，由队列异步完成。
 * ACCEPTED 表示"已可靠接收待处理"，APPLIED 才表示"已完成幂等应用"。
 */
class IngestService
{
    public function __construct(
        private readonly EnvelopeValidator $validator,
        private readonly PayloadDigest $digest,
        private readonly InboxMessageRepository $inboxMessages,
    ) {}

    /**
     * 接收一条外部事件信封。
     *
     * @param  array<string,mixed>  $env
     * @return array{ack:string,kind?:string,message?:string,inbox?:InboxMessage,observations:int,existing?:bool}
     */
    public function accept(array $env, SourceRegistry $source): array
    {
        $error = $this->validator->validate($env, $source);
        if ($error !== null) {
            [$kind, $message] = $error;

            Log::channel('business')->warning('接入报文被拒绝', [
                'envelope_id' => $env['envelopeId'] ?? null,
                'source_system_id' => $source->source_system_id,
                'kind' => $kind,
                'message' => $message,
            ]);

            return [
                'ack' => AckCode::REJECTED,
                'kind' => $kind,
                'message' => $message,
                'observations' => 0,
            ];
        }

        $digest = $this->digest->hash($env['payload']);

        $existing = $this->inboxMessages->findByEnvelope(
            $source->source_system_id,
            $env['envelopeId']
        );
        if ($existing !== null) {
            return $this->resolveExisting($existing, $digest);
        }

        try {
            $inbox = $this->inboxMessages->store($env, $source, $digest);
        } catch (QueryException $e) {
            // 并发下同一信封同时到达：靠数据库唯一约束兜底，
            // 而不是"先查后写"这种有竞态的写法
            $existing = $this->inboxMessages->findByEnvelope(
                $source->source_system_id,
                $env['envelopeId']
            );
            if ($existing !== null) {
                return $this->resolveExisting($existing, $digest);
            }

            throw $e;
        }

        // 交给队列异步应用：接收端到此就返回，不等业务落库
        ApplyIngestJob::dispatch($inbox->id);

        Log::channel('business')->info('接入消息已接收', [
            'inbox_id' => $inbox->id,
            'envelope_id' => $inbox->envelope_id,
            'source_system_id' => $source->source_system_id,
            'county_id' => $source->county_id,
            'contract_id' => $source->contract_id,
            'event_type' => $inbox->event_type,
        ]);

        return [
            'ack' => AckCode::ACCEPTED,
            'inbox' => $inbox,
            'observations' => 0,
        ];
    }

    /**
     * 同一信封再次到达时的结果。
     *
     * 内容一致 → DUPLICATE；内容不同 → 冲突，必须停止副作用并交人工。
     */
    private function resolveExisting(InboxMessage $existing, string $digest): array
    {
        if ($existing->payload_digest !== $digest) {
            Log::channel('business')->warning('接入报文内容冲突', [
                'inbox_id' => $existing->id,
                'envelope_id' => $existing->envelope_id,
                'source_system_id' => $existing->source_system_id,
            ]);

            return [
                'ack' => AckCode::REVIEW_REQUIRED,
                'kind' => AckCode::KIND_CONFLICT,
                'message' => '同一信封标识但内容不同，已停止副作用，待人工复核',
                'inbox' => $existing,
                'observations' => 0,
                'existing' => true,
            ];
        }

        Log::channel('business')->info('接入报文重复', [
            'inbox_id' => $existing->id,
            'envelope_id' => $existing->envelope_id,
            'source_system_id' => $existing->source_system_id,
        ]);

        return [
            'ack' => AckCode::DUPLICATE,
            'inbox' => $existing,
            'observations' => 0,
            'existing' => true,
        ];
    }
}

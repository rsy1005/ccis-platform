<?php

namespace App\Services\Ingest;

use App\Models\InboxMessage;
use App\Models\SourceObservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 应用阶段：把已接收的信封落成来源观察事实。
 *
 * 接收阶段决定"能不能收"（快），应用阶段决定"内容合不合规"（可以慢）。
 * 观察事实写入与主账阶段变更在同一事务内完成，避免半成品状态。
 */
class IngestApplier
{
    /**
     * 按主账 ID 执行应用；已应用或消息不存在时直接返回。
     */
    public function applyById(int $inboxId): void
    {
        $inbox = InboxMessage::find($inboxId);
        if ($inbox === null || $inbox->stage === InboxMessage::STAGE_APPLIED) {
            return;
        }

        try {
            $this->apply($inbox);
        } catch (Throwable $e) {
            Log::channel('exception')->error('接入消息应用失败', [
                'inbox_id' => $inboxId,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            throw $e;
        }
    }

    /**
     * 执行应用，返回写入的观察事实条数。
     */
    public function apply(InboxMessage $inbox): int
    {
        $rows = $this->buildRows($inbox);

        DB::transaction(function () use ($inbox, $rows) {
            if ($rows !== []) {
                // 批量插入：逐条 create 会产生 N 次 SQL
                SourceObservation::insert($rows);
            }

            $inbox->forceFill([
                'stage' => InboxMessage::STAGE_APPLIED,
                'recorded_at' => now(),
            ])->save();
        });

        Log::channel('business')->info('接入消息已完成应用', [
            'inbox_id' => $inbox->id,
            'envelope_id' => $inbox->envelope_id,
            'observations' => count($rows),
        ]);

        return count($rows);
    }

    /**
     * 把载荷规范化为观察事实行。
     *
     * @return array<int,array<string,mixed>>
     */
    private function buildRows(InboxMessage $inbox): array
    {
        $now = now();
        $rows = [];

        foreach ($this->normalizePayload($inbox->payload) as $item) {
            $code = $item['code'] ?? null;
            if ($code === null || $code === '') {
                // 没有指标编码的项无法成为来源事实，跳过而不是造一条假记录
                continue;
            }

            $rows[] = [
                'county_id' => (string) $inbox->county_id,
                'source_system_id' => $inbox->source_system_id,
                'inbox_id' => $inbox->id,
                'patient_ref' => $item['patientRef'] ?? null,
                'device_ref' => $item['deviceRef'] ?? null,
                'object_type' => $item['objectType'] ?? 'Unknown',
                'code' => $code,
                'name' => $item['name'] ?? null,
                'value' => $item['value'] ?? null,
                'unit' => $item['unit'] ?? null,
                'ref_range' => $item['refRange'] ?? null,
                'critical' => (bool) ($item['critical'] ?? false),
                // 缺失原因原样保留：不得用 0 或默认正常值代替未知（基线 §24.10）
                'missing_reason' => $item['missingReason'] ?? null,
                'stale' => (bool) ($item['stale'] ?? false),
                'collected_at' => $inbox->collected_at,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $rows;
    }

    private function normalizePayload(mixed $payload): array
    {
        if (! is_array($payload)) {
            return [];
        }

        if ($payload !== [] && array_keys($payload) !== range(0, count($payload) - 1)) {
            return [$payload];
        }

        return $payload;
    }
}

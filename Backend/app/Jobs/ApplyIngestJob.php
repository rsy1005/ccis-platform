<?php

namespace App\Jobs;

use App\Services\Ingest\IngestApplier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * 应用一条已接收的接入消息。
 *
 * 放进队列是为了让接收端快速返回 ACCEPTED：
 * 「收下」只做结构性判断，很快；「应用」涉及字段语义、单位、缺失处理
 * 和事实落库，才是耗时的部分。
 *
 * 任务本身只负责调度，查主账、判断阶段、写事实都在 IngestApplier（Service）内。
 */
class ApplyIngestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** 最多重试 3 次；重试不得重复产生副作用，靠 stage 判断兜底 */
    public int $tries = 3;

    public function __construct(public readonly int $inboxId) {}

    public function handle(IngestApplier $applier): void
    {
        $applier->applyById($this->inboxId);
    }
}

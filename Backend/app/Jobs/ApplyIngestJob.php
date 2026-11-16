<?php

namespace App\Jobs;

use App\Enums\QueueName;
use App\Services\Ingest\IngestApplier;

/**
 * 应用一条已接收的接入消息。
 *
 * 放进队列是为了让接收端快速返回 ACCEPTED：
 * 「收下」只做结构性判断，很快；「应用」涉及字段语义、单位、缺失处理
 * 和事实落库，才是耗时的部分。
 *
 * 任务本身只负责调度，查主账、判断阶段、写事实都在 IngestApplier（Service）内。
 */
class ApplyIngestJob extends BaseJob
{
    public function __construct(public readonly int $inboxId)
    {
        parent::__construct();
    }

    protected function queue(): QueueName
    {
        return QueueName::INGEST;
    }

    public function handle(IngestApplier $applier): void
    {
        $this->restoreTrace();
        $applier->applyById($this->inboxId);
    }
}

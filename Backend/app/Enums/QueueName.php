<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * 队列名（config/queue.php 之外的逻辑划分）。
 *
 * 分队列是为了让慢任务互不阻塞：
 *   - INGEST 接入应用：持续高频，不能被导出任务堵住；
 *   - NOTIFY 通知发送：外部接口失败重试，不能拖累救治主流程；
 *   - EXPORT 导出生成：长任务、占内存；
 *   - AUDIT  审计补写：可降级。
 */
enum QueueName: string
{
    use EnumHelpers;

    case DEFAULT = 'default';
    case INGEST = 'ingest';
    case NOTIFY = 'notify';
    case EXPORT = 'export';
    case AUDIT = 'audit';
}

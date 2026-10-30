<?php

namespace App\Jobs;

use App\Enums\QueueName;
use App\Support\Context\RequestContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 队列任务基类。
 *
 * 统一三件事，避免每个 Job 各写一套：
 *   1. 重试与退避：默认 3 次、10s / 60s / 300s，外部接口抖动不至于一次就丢；
 *   2. 追踪透传：派发时固化 trace_id，执行时恢复，队列里的日志能接回原请求；
 *   3. 失败落日志：写 exception 通道，供告警与补采。
 *
 * 子类 handle() 首行调用 restoreTrace()，并在 queue() 指定队列。
 */
abstract class BaseJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> 重试间隔（秒） */
    public array $backoff = [10, 60, 300];

    public int $timeout = 120;

    /** 派发时的 trace_id，执行时恢复到 RequestContext */
    public ?string $traceId = null;

    public function __construct()
    {
        $this->traceId = RequestContext::traceId();
        $this->onQueue($this->queue()->value);
    }

    /**
     * 任务所属队列，子类按任务性质覆写。
     */
    protected function queue(): QueueName
    {
        return QueueName::DEFAULT;
    }

    /**
     * 恢复派发时的追踪上下文，子类 handle() 首行调用。
     */
    protected function restoreTrace(): void
    {
        RequestContext::setTraceId($this->traceId);
    }

    /**
     * 最终失败回调（重试耗尽后由队列调用）。
     */
    public function failed(Throwable $exception): void
    {
        Log::channel('exception')->error('队列任务失败', [
            'job' => static::class,
            'queue' => $this->queue()->value,
            'trace_id' => $this->traceId,
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ]);
    }
}

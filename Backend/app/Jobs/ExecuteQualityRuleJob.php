<?php

namespace App\Jobs;

use App\Models\QualityRule;
use App\Services\Quality\RuleEngineService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * 质控规则定时执行任务（接口文档 06 §4.3）。
 *
 * 由 Scheduler 按 quality_rules.enabled=1 的规则批量分发；
 * 与手动执行共用 RuleEngineService，run_type=SCHEDULED。
 */
class ExecuteQualityRuleJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        private readonly int $ruleId,
    ) {}

    public function handle(RuleEngineService $engine): void
    {
        $rule = QualityRule::query()->find($this->ruleId);

        if ($rule === null || (int) $rule->enabled !== 1) {
            return;
        }

        $engine->execute($this->ruleId, null);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('质控规则定时执行失败', ['rule_id' => $this->ruleId, 'error' => $exception->getMessage()]);
    }
}

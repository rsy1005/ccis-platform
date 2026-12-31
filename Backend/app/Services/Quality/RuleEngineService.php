<?php

namespace App\Services\Quality;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\QualityIssue;
use App\Models\QualityIssueLog;
use App\Models\QualityRule;
use App\Models\QualityRuleRun;
use App\Models\QualityStandard;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * 质控规则引擎（接口文档 06 4.3.5 试跑 / 4.3.6 执行）。
 *
 * 试跑（dry-run）：计算指标值、判定命中，只落执行记录，不生成问题；
 * 执行（execute）：命中时自动创建 quality_issues（source=RULE）；
 * 同一规则存在未关闭的规则触发问题时跳过建单，避免重复登记。
 */
class RuleEngineService
{
    public function __construct(
        private readonly RuleMetricRegistry $registry,
        private readonly RuleConditionValidator $validator,
    ) {}

    /**
     * 试跑：只统计不落问题。
     *
     * @return array<string, mixed>
     */
    public function dryRun(int $ruleId, ?User $operator = null): array
    {
        $rule = $this->findRule($ruleId);

        return $this->run($rule, QualityRuleRun::TYPE_MANUAL, $operator, createIssue: false);
    }

    /**
     * 正式执行：命中且无未关闭的同类问题时自动登记质控问题。
     *
     * @return array<string, mixed>
     */
    public function execute(int $ruleId, ?User $operator = null): array
    {
        $rule = $this->findRule($ruleId);

        return $this->run($rule, QualityRuleRun::TYPE_MANUAL, $operator, createIssue: true);
    }

    /**
     * 引擎核心：算指标 → 判命中 → 落记录 →（可选）建问题。
     *
     * @param  QualityRule  $rule
     * @return array<string, mixed>
     */
    private function run(QualityRule $rule, string $runType, ?User $operator, bool $createIssue): array
    {
        try {
            $condition = $this->validator->validate($rule->condition_json);
            $metricValue = $this->registry->metricValue($condition['metric']);
            $matched = $this->validator->matches($metricValue, $condition['operator'], $condition['value']);

            $detail = sprintf(
                '指标「%s」当前值 %s %s 阈值 %s，%s',
                $this->registry->label($condition['metric']),
                $metricValue,
                $condition['operator'],
                $condition['value'],
                $matched ? '条件命中' : '未命中'
            );

            $issueId = null;

            if ($matched && $createIssue) {
                $issueId = $this->createIssueIfAbsent($rule, $condition, $metricValue, $operator);
                if ($issueId === null) {
                    $detail .= '；该规则已存在未关闭的触发问题，跳过重复登记';
                }
            }

            $this->recordRun($rule->id, $runType, QualityRuleRun::STATUS_SUCCESS, $matched, (string) $metricValue, $detail, $operator);

            return [
                'ruleId' => (string) $rule->id,
                'runType' => $runType,
                'status' => QualityRuleRun::STATUS_SUCCESS,
                'matched' => $matched,
                'metric' => $condition['metric'],
                'metricLabel' => $this->registry->label($condition['metric']),
                'metricValue' => $metricValue,
                'threshold' => $condition['value'],
                'operator' => $condition['operator'],
                'detail' => $detail,
                'issueId' => $issueId === null ? null : (string) $issueId,
            ];
        } catch (BusinessException $exception) {
            $this->recordRun($rule->id, $runType, QualityRuleRun::STATUS_FAILED, false, null, $exception->getMessage(), $operator);

            throw $exception;
        } catch (Throwable $exception) {
            $this->recordRun($rule->id, $runType, QualityRuleRun::STATUS_FAILED, false, null, '规则执行异常：'.$exception->getMessage(), $operator);

            throw new BusinessException('规则执行异常', ResponseCode::BUSINESS_ERROR);
        }
    }

    /**
     * 命中建单：同一规则存在未关闭的规则触发问题时返回 null（跳过）。
     */
    private function createIssueIfAbsent(QualityRule $rule, array $condition, float $metricValue, ?User $operator): ?int
    {
        $exists = QualityIssue::where('rule_id', $rule->id)
            ->where('source', QualityIssue::SOURCE_RULE)
            ->whereIn('status', [QualityIssue::STATUS_PENDING, QualityIssue::STATUS_PROCESSING, QualityIssue::STATUS_RESOLVED])
            ->exists();

        if ($exists) {
            return null;
        }

        $issueNo = sprintf('QI-%s-%s', now()->format('Ymd'), strtoupper(bin2hex(random_bytes(2))));

        $issue = DB::transaction(function () use ($rule, $condition, $metricValue, $issueNo, $operator): QualityIssue {
            $issue = QualityIssue::create([
                'issue_no' => $issueNo,
                'title' => sprintf('【规则触发】%s', $rule->name),
                'description' => sprintf(
                    '规则「%s」命中：指标「%s」当前值 %s %s 阈值 %s。',
                    $rule->name,
                    $this->registry->label($condition['metric']),
                    $metricValue,
                    $condition['operator'],
                    $condition['value']
                ),
                'source' => QualityIssue::SOURCE_RULE,
                'rule_id' => $rule->id,
                'status' => QualityIssue::STATUS_PENDING,
                'created_by' => $operator?->id,
                'created_by_name' => $operator?->name ?? '质控规则引擎',
            ]);

            QualityIssueLog::create([
                'issue_id' => $issue->id,
                'action' => QualityIssueLog::ACTION_CREATE,
                'detail' => '规则执行命中，自动登记质控问题',
                'operator' => $operator?->name ?? '质控规则引擎',
                'operator_id' => $operator?->id,
                'created_at' => now(),
            ]);

            return $issue;
        });

        return (int) $issue->id;
    }

    private function recordRun(
        int $ruleId,
        string $runType,
        string $status,
        bool $matched,
        ?string $metricValue,
        ?string $detail,
        ?User $operator
    ): void {
        QualityRuleRun::create([
            'rule_id' => $ruleId,
            'run_type' => $runType,
            'status' => $status,
            'matched' => $matched ? 1 : 0,
            'metric_value' => $metricValue,
            'detail' => $detail,
            'operator_id' => $operator?->id,
            'operator' => $operator?->name,
            'created_at' => now(),
        ]);
    }

    private function findRule(int $ruleId): QualityRule
    {
        /** @var QualityRule|null $rule */
        $rule = QualityRule::query()->find($ruleId);

        if ($rule === null) {
            throw new BusinessException('质控规则不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        if ((int) $rule->enabled !== 1) {
            throw new BusinessException('规则已停用，请先启用再试跑或执行', ResponseCode::BUSINESS_STATE_FORBIDDEN);
        }

        // 引用的标准已停用：不阻断，给出可读提示（接口文档特别说明）
        $standard = QualityStandard::find($rule->standard_id);

        if ($rule->standard_id !== null && ($standard === null || (int) $standard->enabled !== 1)) {
            throw new BusinessException('该规则引用的质控标准已停用，请确认后再执行', ResponseCode::BUSINESS_STATE_FORBIDDEN);
        }

        return $rule;
    }
}

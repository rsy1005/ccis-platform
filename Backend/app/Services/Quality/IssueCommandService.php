<?php

namespace App\Services\Quality;

use App\Exceptions\BusinessException;
use App\Models\QualityIssue;
use App\Models\QualityIssueLog;
use App\Models\User;
use App\Enums\ResponseCode;
use Illuminate\Support\Facades\DB;

/**
 * 质控问题命令服务：登记 / 整改处理 / 关闭 / 重开（接口文档 06 4.1.2~4.1.5）。
 *
 * 全部状态流转写入 quality_issue_logs，形成整改时间线。
 */
class IssueCommandService
{
    public function __construct(
        private readonly IssueDetailService $detailService,
    ) {}

    /**
     * 4.1.2 登记质控问题。
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function create(array $payload, User $operator): array
    {
        $issue = DB::transaction(function () use ($payload, $operator): QualityIssue {
            $issue = QualityIssue::create([
                ...$payload,
                'issue_no' => $this->nextIssueNo(),
                'source' => QualityIssue::SOURCE_MANUAL,
                'status' => QualityIssue::STATUS_PENDING,
                'created_by' => $operator->id,
                'created_by_name' => $operator->name,
            ]);

            QualityIssueLog::create([
                'issue_id' => $issue->id,
                'action' => QualityIssueLog::ACTION_CREATE,
                'detail' => '登记质控问题',
                'operator' => $operator->name,
                'operator_id' => $operator->id,
                'created_at' => now(),
            ]);

            return $issue;
        });

        return $this->detailService->detail((int) $issue->id);
    }

    /**
     * 4.1.4 整改处理（PENDING / PROCESSING → RESOLVED）。
     *
     * @return array<string, mixed>
     */
    public function process(int $id, string $remark, ?string $handler, User $operator): array
    {
        $issue = $this->findIssue($id);

        if (! in_array($issue->status, [QualityIssue::STATUS_PENDING, QualityIssue::STATUS_PROCESSING], true)) {
            throw new BusinessException('当前状态不可整改处理', ResponseCode::BUSINESS_STATE_FORBIDDEN);
        }

        DB::transaction(function () use ($issue, $remark, $handler, $operator): void {
            $issue->forceFill([
                'status' => QualityIssue::STATUS_RESOLVED,
                'process_remark' => $remark,
                'handler' => $handler ?? $issue->handler,
            ])->save();

            QualityIssueLog::create([
                'issue_id' => $issue->id,
                'action' => QualityIssueLog::ACTION_PROCESS,
                'detail' => $remark,
                'operator' => $operator->name,
                'operator_id' => $operator->id,
                'created_at' => now(),
            ]);
        });

        return $this->detailService->detail($id);
    }

    /**
     * 4.1.5 关闭问题（未关闭状态 → CLOSED）。
     *
     * @return array<string, mixed>
     */
    public function close(int $id, User $operator): array
    {
        $issue = $this->findIssue($id);

        if ($issue->status === QualityIssue::STATUS_CLOSED) {
            throw new BusinessException('问题已关闭，请勿重复操作', ResponseCode::BUSINESS_STATE_FORBIDDEN);
        }

        DB::transaction(function () use ($issue, $operator): void {
            $issue->forceFill(['status' => QualityIssue::STATUS_CLOSED])->save();

            QualityIssueLog::create([
                'issue_id' => $issue->id,
                'action' => QualityIssueLog::ACTION_CLOSE,
                'detail' => '关闭质控问题',
                'operator' => $operator->name,
                'operator_id' => $operator->id,
                'created_at' => now(),
            ]);
        });

        return $this->detailService->detail($id);
    }

    /**
     * 4.1.5 重开问题（RESOLVED / CLOSED → PROCESSING）。
     *
     * @return array<string, mixed>
     */
    public function reopen(int $id, User $operator): array
    {
        $issue = $this->findIssue($id);

        if (! in_array($issue->status, [QualityIssue::STATUS_RESOLVED, QualityIssue::STATUS_CLOSED], true)) {
            throw new BusinessException('仅已处理或已关闭的问题可重开', ResponseCode::BUSINESS_STATE_FORBIDDEN);
        }

        DB::transaction(function () use ($issue, $operator): void {
            $issue->forceFill(['status' => QualityIssue::STATUS_PROCESSING])->save();

            QualityIssueLog::create([
                'issue_id' => $issue->id,
                'action' => QualityIssueLog::ACTION_REOPEN,
                'detail' => '重开质控问题，继续整改',
                'operator' => $operator->name,
                'operator_id' => $operator->id,
                'created_at' => now(),
            ]);
        });

        return $this->detailService->detail($id);
    }

    private function findIssue(int $id): QualityIssue
    {
        /** @var QualityIssue|null $issue */
        $issue = QualityIssue::query()->find($id);

        if ($issue === null) {
            throw new BusinessException('质控问题不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        return $issue;
    }

    /**
     * 问题编号：QI-yyyyMMdd-当日序号（同秒并发由唯一索引兜底重试一次）。
     */
    private function nextIssueNo(): string
    {
        $date = now()->format('Ymd');
        $seq = (int) QualityIssue::withTrashed()
            ->whereDate('created_at', today())
            ->count() + 1;

        $no = sprintf('QI-%s-%04d', $date, $seq);

        if (QualityIssue::withTrashed()->where('issue_no', $no)->exists()) {
            $no = sprintf('QI-%s-%04d', $date, $seq + random_int(1, 999));
        }

        return $no;
    }
}

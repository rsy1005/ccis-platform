<?php

namespace App\Services\Quality;

use App\Exceptions\BusinessException;
use App\Models\QualityIssue;
use App\Models\QualityIssueLog;
use App\Enums\ResponseCode;

/**
 * 质控问题详情查询（接口文档 06 4.1.3）：问题主信息 + 状态流转时间线。
 */
class IssueDetailService
{
    /**
     * @return array<string, mixed>
     */
    public function detail(int $id): array
    {
        /** @var QualityIssue|null $issue */
        $issue = QualityIssue::query()->find($id);

        if ($issue === null) {
            throw new BusinessException('质控问题不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        $logs = QualityIssueLog::query()
            ->where('issue_id', $id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (QualityIssueLog $log) => [
                'id' => (string) $log->id,
                'action' => $log->action,
                'detail' => $log->detail,
                'operator' => $log->operator,
                'createdAt' => optional($log->created_at)->format('Y-m-d H:i:s'),
            ])
            ->all();

        return [
            'id' => (string) $issue->id,
            'issueNo' => $issue->issue_no,
            'title' => $issue->title,
            'description' => $issue->description,
            'dept' => $issue->dept,
            'source' => $issue->source,
            'ruleId' => $issue->rule_id === null ? null : (string) $issue->rule_id,
            'status' => $issue->status,
            'handler' => $issue->handler,
            'deadline' => $issue->deadline?->format('Y-m-d'),
            'processRemark' => $issue->process_remark,
            'createdByName' => $issue->created_by_name,
            'createdAt' => optional($issue->created_at)->format('Y-m-d H:i:s'),
            'logs' => $logs,
        ];
    }
}

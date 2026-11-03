<?php

namespace App\Services\EmergencyDispatch\DispatchTask;

use App\Enums\Ems\AgeUnit;
use App\Enums\Ems\DispatchTaskStatus;
use App\Enums\Ems\EventSource;
use App\Enums\Ems\Gender;
use App\Enums\Ems\SyncStatus;
use App\Models\EmsDispatchTask;
use App\Support\PageResult;
use App\Support\Query\LikePattern;

/**
 * 120 待派车任务列表（GET /api/v1/dispatch/tasks）。
 *
 * 调度台入口：默认展示 EXT_120 来源、待派车状态的任务，
 * 关键字按任务号或地址模糊匹配；任务由后端定时同步，前端不提供手动同步。
 */
class DispatchTaskListService
{
    /**
     * @param  array{pageNum: int, pageSize: int}  $pagination
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function paginate(array $pagination, array $filters): array
    {
        $source = $filters['source'] ?: EventSource::EXT_120->value;
        $status = $filters['status'] ?: DispatchTaskStatus::PENDING->value;
        $keyword = LikePattern::contains($filters['keyword'] ?? null);

        $paginator = EmsDispatchTask::query()
            ->with(['patient', 'event:id,event_no,chief_complaint'])
            ->where('source', $source)
            ->where('status', $status)
            ->when($filters['orgId'] ?? null, fn ($query, $value) => $query->where('org_id', $value))
            ->when($keyword, fn ($query, $value) => $query->where(
                fn ($builder) => $builder
                    ->where('task_no', 'like', $value)
                    ->orWhere('address', 'like', $value)
            ))
            ->orderBy('call_time')
            ->orderBy('id')
            ->paginate($pagination['pageSize'], ['*'], 'page', $pagination['pageNum']);

        $result = PageResult::from($paginator);
        $result['list'] = array_map(
            fn (EmsDispatchTask $task): array => $this->format($task),
            $paginator->items()
        );

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function format(EmsDispatchTask $task): array
    {
        return [
            'id' => (string) $task->id,
            'taskNo' => $task->task_no,
            'extTaskNo' => $task->ext_task_no,
            'status' => $task->status,
            'callTime' => $task->call_time?->format('Y-m-d H:i:s'),
            'address' => $task->address,
            'patientSummary' => $this->patientSummary($task),
            'source' => $task->source,
            'syncedAt' => $task->synced_at?->format('Y-m-d H:i:s'),
            'syncStatus' => (SyncStatus::tryFrom((string) $task->sync_status) ?? SyncStatus::NONE)->apiLabel(),
        ];
    }

    /**
     * 患者摘要：姓名，性别，年龄，主诉。
     */
    private function patientSummary(EmsDispatchTask $task): ?string
    {
        $patient = $task->patient;
        $complaint = $task->event?->chief_complaint;

        if ($patient === null) {
            return $complaint;
        }

        $parts = [
            $patient->name,
            (Gender::tryFrom((string) $patient->gender) ?? Gender::UNKNOWN)->label(),
        ];

        if ($patient->age !== null) {
            $unit = (AgeUnit::tryFrom((string) $patient->age_unit) ?? AgeUnit::YEAR)->label();
            $parts[] = $patient->age.$unit;
        }

        if ($complaint !== null && $complaint !== '') {
            $parts[] = $complaint;
        }

        return implode('，', array_filter($parts, fn ($value) => $value !== null && $value !== ''));
    }
}

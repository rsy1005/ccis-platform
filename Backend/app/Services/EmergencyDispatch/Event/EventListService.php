<?php

namespace App\Services\EmergencyDispatch\Event;

use App\Enums\Ems\EventStatus;
use App\Models\EmsEvent;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;

/**
 * 急救事件列表查询（GET /api/v1/events）。
 *
 * 列表只返回事件摘要与患者摘要，不返回完整病历与体征；
 * 进行中/待派车/今日关闭统计随列表一并返回。
 */
class EventListService
{
    /**
     * @param  array{pageNum: int, pageSize: int}  $pagination
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function paginate(array $pagination, array $filters): array
    {
        $paginator = $this->query($filters)->paginate(
            $pagination['pageSize'],
            ['*'],
            'page',
            $pagination['pageNum']
        );

        $result = PageResult::from($paginator);
        $result['stats'] = $this->stats();
        $result['list'] = array_map(
            fn (EmsEvent $event): array => $this->format($event),
            $paginator->items()
        );

        return $result;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function query(array $filters): Builder
    {
        $keyword = LikePattern::contains($filters['keyword'] ?? null);

        return EmsEvent::query()
            ->with(['patient', 'targetOrg'])
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when($filters['riskLevel'] ?? null, fn ($query, $value) => $query->where('risk_level', $value))
            ->when($filters['targetOrgId'] ?? null, fn ($query, $value) => $query->where('target_org_id', $value))
            ->when(
                $filters['taskNo'] ?? null,
                fn ($query, $value) => $query->whereHas(
                    'dispatchTasks',
                    fn ($task) => $task->where('task_no', $value)
                )
            )
            ->when($keyword, fn ($query, $value) => $query->where('chief_complaint', 'like', $value))
            ->orderByDesc('call_time')
            ->orderByDesc('id');
    }

    /**
     * 列表统计：进行中、待派车、今日已关闭。
     *
     * @return array{inProgressCount: int, pendingDispatchCount: int, closedTodayCount: int}
     */
    private function stats(): array
    {
        return [
            'inProgressCount' => EmsEvent::query()
                ->where('status', '!=', EventStatus::CLOSED->value)
                ->count(),
            'pendingDispatchCount' => EmsEvent::query()
                ->where('status', EventStatus::ACCEPTED->value)
                ->count(),
            'closedTodayCount' => EmsEvent::query()
                ->where('status', EventStatus::CLOSED->value)
                ->where('closed_at', '>=', now()->startOfDay())
                ->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function format(EmsEvent $event): array
    {
        $patient = $event->patient;

        return [
            'id' => (string) $event->id,
            'eventNo' => $event->event_no,
            'status' => $event->status,
            'riskLevel' => $event->risk_level,
            'triageLevel' => $event->triage_level,
            'chiefComplaint' => $event->chief_complaint,
            'callTime' => $event->call_time?->format('Y-m-d H:i:s'),
            'targetOrgId' => $event->target_org_id === null ? null : (string) $event->target_org_id,
            'targetOrgName' => $event->targetOrg?->name,
            'patient' => $patient === null ? null : [
                'id' => (string) $patient->id,
                'patientNo' => $patient->patient_no,
                'name' => $patient->name,
                'gender' => $patient->gender,
                'age' => $patient->age,
                'stage' => $patient->stage,
            ],
        ];
    }
}

<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Models\CstConsultation;
use App\Support\Context\RequestContext;
use App\Support\Query\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * 会诊单列表查询（接口文档 4.3.1）。
 *
 * 承接状态（assignment）与会诊状态（status）分开筛选、分开返回；
 * scope=ALL 本阶段不做机构过滤（RBAC 暂缓，见 agent.md 第二节），
 * 待权限体系落地后在此处补机构维度的可见范围过滤。
 */
class ConsultationListService
{
    /**
     * 列表只取卡片需要的列，不查 ext_response 等大字段。
     */
    private const COLUMNS = [
        'id', 'consult_no', 'title', 'status', 'source', 'patient_id',
        'media_mode', 'rtc_sync_status', 'rtc_status', 'room_status',
        'applicant_org_id', 'target_org_id', 'target_dept_id',
        'queue_id', 'assignment_status', 'assignee_id', 'assigned_at',
        'sla_deadline', 'version', 'created_at',
    ];

    public function __construct(
        private readonly AssignmentPresenter $assignmentPresenter,
        private readonly DutyQueueResolver $queueResolver,
        private readonly ConsultationNameLookup $names,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function paginate(array $filters, int $pageNum, int $pageSize): array
    {
        /** @var LengthAwarePaginator<CstConsultation> $paginator */
        $paginator = $this->baseQuery($filters)
            ->with([
                'patient:id,patient_no,name',
                'dutyQueue:id,dept_id,name,confirm_limit_minutes,fallback_doctor_id',
                'assignee:id,name',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($pageSize, self::COLUMNS, 'page', $pageNum);

        return [
            'pageNum' => (int) $paginator->currentPage(),
            'pageSize' => (int) $paginator->perPage(),
            'total' => (int) $paginator->total(),
            'list' => $this->presentRows(collect($paginator->items())),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function baseQuery(array $filters): Builder
    {
        $query = CstConsultation::query()->select(self::COLUMNS);

        $this->applyScopeFilter($query, $filters);
        $this->applyCommonFilters($query, $filters);

        return $query;
    }

    /**
     * scope 与 assignmentStatus 的取舍：同传时以 assignmentStatus 为准（文档业务规则）。
     *
     * @param  Builder<CstConsultation>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyScopeFilter(Builder $query, array $filters): void
    {
        $assignmentStatus = $filters['assignment_status'] ?? null;

        if (! empty($assignmentStatus)) {
            $query->where('assignment_status', $assignmentStatus);

            return;
        }

        match ($filters['scope'] ?? 'PENDING') {
            'PENDING' => $query->where('assignment_status', AssignmentStatus::PENDING->value),
            'MINE' => $query->where('assignment_status', AssignmentStatus::ACCEPTED->value)
                ->where('assignee_id', (int) RequestContext::userId()),
            default => null, // ALL：RBAC 暂缓期间不加机构过滤
        };
    }

    /**
     * @param  Builder<CstConsultation>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyCommonFilters(Builder $query, array $filters): void
    {
        foreach ([
            'status' => 'status',
            'source' => 'source',
            'hospital_id' => 'target_org_id',
            'dept_id' => 'target_dept_id',
            'patient_id' => 'patient_id',
        ] as $key => $column) {
            if (! empty($filters[$key])) {
                $query->where($column, $filters[$key]);
            }
        }

        if (! empty($filters['queue_id'])) {
            // 值班队列筛选语义即「该队列下的待接单」（接口文档 4.3.1）
            $query->where('queue_id', (int) $filters['queue_id'])
                ->where('assignment_status', AssignmentStatus::PENDING->value);
        }

        if (! empty($filters['waiting_over'])) {
            // 用定时任务落库的 sla_status 过滤（命中部分索引）；
            // 展示用的 slaStatus 由 AssignmentPresenter 实时计算，两者口径一致
            $query->where('sla_status', 'OVERDUE');
        }

        $keyword = LikePattern::contains($filters['keyword'] ?? null);

        if ($keyword !== null) {
            $query->where(function (Builder $inner) use ($keyword) {
                $inner->where('title', 'like', $keyword)
                    ->orWhere('consult_no', 'like', $keyword);
            });
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, CstConsultation>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function presentRows($rows): array
    {
        $orgNames = $this->names->organizations(
            $rows->flatMap(fn (CstConsultation $row) => [$row->applicant_org_id, $row->target_org_id])->all()
        );
        $deptNames = $this->names->departments($rows->pluck('target_dept_id')->all());
        $fallbackDoctors = $this->queueResolver->fallbackDoctorsForQueues($rows->pluck('dutyQueue')->filter());

        return $rows
            ->map(fn (CstConsultation $row) => $this->presentRow($row, $orgNames, $deptNames, $fallbackDoctors))
            ->all();
    }

    /**
     * @param  array<int, string>  $orgNames
     * @param  array<int, string>  $deptNames
     * @param  array<int, \App\Models\User>  $fallbackDoctors
     * @return array<string, mixed>
     */
    private function presentRow(
        CstConsultation $row,
        array $orgNames,
        array $deptNames,
        array $fallbackDoctors
    ): array {
        $queue = $row->dutyQueue;
        $fallbackDoctor = $queue === null ? null : ($fallbackDoctors[(int) $queue->id] ?? null);
        $assignment = $this->assignmentPresenter->present($row, $queue, $fallbackDoctor);

        return [
            'id' => (string) $row->id,
            'consultNo' => $row->consult_no,
            'title' => $row->title,
            'status' => $row->status,
            'source' => $row->source,
            'patientId' => $row->patient_id === null ? null : (string) $row->patient_id,
            'patientName' => $row->patient?->name,
            'applicantOrgName' => $this->name($orgNames, $row->applicant_org_id),
            'targetOrgName' => $this->name($orgNames, $row->target_org_id),
            'targetDeptName' => $this->name($deptNames, $row->target_dept_id),
            'mediaMode' => $row->media_mode,
            'rtcSyncStatus' => (int) $row->rtc_sync_status,
            'rtcStatus' => $row->rtc_status,
            'roomStatus' => $row->room_status,
            'assignment' => $assignment,
            // 冗余到行级，便于前端卡片直接展示（文档要求）
            'waitingSeconds' => $assignment['waitingSeconds'],
            'slaStatus' => $assignment['slaStatus'],
            'createdAt' => optional($row->created_at)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param  array<int, string>  $names
     */
    private function name(array $names, mixed $id): ?string
    {
        return $id === null ? null : ($names[(int) $id] ?? null);
    }
}

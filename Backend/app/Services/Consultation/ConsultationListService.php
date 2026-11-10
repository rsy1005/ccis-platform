<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Models\CstConsultation;
use App\Models\User;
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
        'applicant_id', 'applicant_org_id', 'target_org_id', 'target_dept_id', 'target_doctor_id',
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
    public function paginate(array $filters, int $pageNum, int $pageSize, ?User $operator = null): array
    {
        /** @var LengthAwarePaginator<CstConsultation> $paginator */
        $paginator = $this->baseQuery($filters, $operator)
            ->with([
                'patient:id,patient_no,name,gender,age',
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
    private function baseQuery(array $filters, ?User $operator): Builder
    {
        // cst_consultation 是会诊与远程监护共用表，必须按 biz_category 隔离
        $query = CstConsultation::query()
            ->where('biz_category', 'CONSULT')
            ->select(self::COLUMNS);

        $this->applyScopeFilter($query, $filters, $operator);
        $this->applyCommonFilters($query, $filters);

        return $query;
    }

    /**
     * scope 与 assignmentStatus 的取舍：同传时以 assignmentStatus 为准（文档业务规则）。
     *
     * @param  Builder<CstConsultation>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyScopeFilter(Builder $query, array $filters, ?User $operator): void
    {
        $assignmentStatus = $filters['assignment_status'] ?? null;

        if (! empty($assignmentStatus)) {
            $query->where('assignment_status', $assignmentStatus);

            return;
        }

        match ($filters['scope'] ?? 'PENDING') {
            'PENDING' => $query->where('assignment_status', AssignmentStatus::PENDING->value),
            // 转交待确认期间原负责人仍是实际负责人，必须继续出现在「我的会诊」
            'MINE' => $query->whereIn('assignment_status', [
                AssignmentStatus::ACCEPTED->value,
                AssignmentStatus::TRANSFERRING->value,
            ])->where('assignee_id', (int) RequestContext::userId()),
            // ALL：RBAC 暂缓期间按「本机构参与」限定可见范围（申请机构或接收机构）
            default => $this->applyOrganizationScope($query, $operator),
        };
    }

    /**
     * 机构可见范围：申请机构或接收机构等于登录用户所属机构；账号无机构时不加过滤。
     *
     * @param  Builder<CstConsultation>  $query
     */
    private function applyOrganizationScope(Builder $query, ?User $operator): void
    {
        $orgId = $operator?->org_id;

        if ($orgId === null) {
            return;
        }

        $query->where(function (Builder $inner) use ($orgId) {
            $inner->where('applicant_org_id', (int) $orgId)
                ->orWhere('target_org_id', (int) $orgId);
        });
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
            // 实时口径过滤：建单时间 + 队列当前时限 已超过当前时刻即算超时。
            // 与 AssignmentPresenter 的展示值同一套算法（队列时限取当前值），
            // 不依赖落库 sla_status —— 该列只有定时任务在写，未跑到时恒为 NORMAL。
            // 必须同时限定 assignment_status='PENDING'：语义是「已超时且未接单」。
            $query->where('assignment_status', AssignmentStatus::PENDING->value)
                ->whereExists(function ($sub) {
                    $sub->selectRaw('1')
                        ->from('sys_duty_queue as q')
                        ->whereColumn('q.id', 'cst_consultation.queue_id')
                        ->whereNull('q.deleted_at')
                        ->where('q.confirm_limit_minutes', '>', 0)
                        ->whereRaw(
                            "cst_consultation.created_at <= now() - (q.confirm_limit_minutes * interval '1 minute')"
                        );
                });
        }

        $keyword = LikePattern::contains($filters['keyword'] ?? null);

        if ($keyword !== null) {
            $query->where(function (Builder $inner) use ($keyword) {
                $inner->where('title', 'like', $keyword)
                    ->orWhere('consult_no', 'like', $keyword)
                    ->orWhereHas('patient', fn (Builder $patient) => $patient->where('name', 'like', $keyword));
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
        // 申请人与指定医生姓名：列表卡片要展示，批量解析避免逐行查询
        $users = $this->names->users(
            $rows->flatMap(fn (CstConsultation $row) => [$row->applicant_id, $row->target_doctor_id])->all()
        );

        return $rows
            ->map(fn (CstConsultation $row) => $this->presentRow($row, $orgNames, $deptNames, $fallbackDoctors, $users))
            ->all();
    }

    /**
     * @param  array<int, string>  $orgNames
     * @param  array<int, string>  $deptNames
     * @param  array<int, \App\Models\User>  $fallbackDoctors
     * @param  array<int, \App\Models\User>  $users
     * @return array<string, mixed>
     */
    private function presentRow(
        CstConsultation $row,
        array $orgNames,
        array $deptNames,
        array $fallbackDoctors,
        array $users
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
            'patientNo' => $row->patient?->patient_no,
            'patientName' => $row->patient?->name,
            'gender' => $row->patient?->gender,
            'age' => $row->patient?->age === null ? null : (int) $row->patient->age,
            'applicantName' => $this->userName($users, $row->applicant_id),
            'targetDoctorName' => $this->userName($users, $row->target_doctor_id),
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
            // 乐观锁版本号：接单/开始/转交等动作的入参，列表带出可省一次详情请求
            'version' => (int) $row->version,
            'createdAt' => optional($row->created_at)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param  array<int, \App\Models\User>  $users  用户 ID => 模型
     */
    private function userName(array $users, mixed $id): ?string
    {
        return $id === null ? null : ($users[(int) $id]->name ?? null);
    }

    /**
     * @param  array<int, string>  $names
     */
    private function name(array $names, mixed $id): ?string
    {
        return $id === null ? null : ($names[(int) $id] ?? null);
    }
}

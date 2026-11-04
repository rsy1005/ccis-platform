<?php

namespace App\Services\DutyQueue;

use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\SysDutyQueue;
use App\Models\SysDutyShift;
use App\Models\User;
use App\Support\Security\Masker;
use Illuminate\Support\Carbon;

/**
 * 值班队列查询（接口文档 4.3.26）。
 *
 * 只读：查机构/科室的值班队列配置与当班人员，供会诊发起解析承接方、
 * 待接单页展示「找谁」、超时后展示兜底值班医生。
 *
 * 兜底医生的姓名与电话**不落库**，每次查询实时取 sys_user 并脱敏，
 * 人员改名换号后自动跟随，不会出现快照过期。
 */
class DutyQueueListService
{
    public function __construct(
        private readonly DutyQueueOnDutyResolver $onDutyResolver,
    ) {}

    /**
     * @param  array{org_id: ?int, dept_id: ?int, at: Carbon, enabled_only: bool}  $filters
     * @return array<string, mixed>
     */
    public function list(array $filters, ?User $operator = null): array
    {
        // orgId 不传时取当前登录用户所属机构
        if ($filters['org_id'] === null) {
            $filters['org_id'] = $operator?->org_id === null ? null : (int) $operator->org_id;
        }

        $queues = $this->query($filters);

        $total = (clone $queues)->count();

        $queues = $queues->get();

        if ($queues->isEmpty()) {
            return ['total' => 0, 'list' => []];
        }

        $onDuty = $this->onDutyResolver->resolve($queues, $filters['at']);
        $fallbacks = $this->fallbackDoctors($queues, $filters['at']);

        $orgNames = $this->orgNames($queues);
        $deptNames = $this->deptNames($queues);

        return [
            'total' => $total,
            'list' => $queues
                ->map(fn (SysDutyQueue $queue) => $this->present(
                    $queue,
                    $onDuty[(int) $queue->id] ?? [],
                    $fallbacks[(int) $queue->id] ?? null,
                    $orgNames,
                    $deptNames
                ))
                ->all(),
        ];
    }

    /**
     * 队列查询：机构必填（不传取当前登录用户所属机构），科室选填。
     */
    private function query(array $filters)
    {
        $query = SysDutyQueue::query();

        if ($filters['enabled_only']) {
            $query->enabled();
        }

        if ($filters['org_id'] !== null) {
            $query->where('org_id', $filters['org_id']);
        }

        if ($filters['dept_id'] !== null) {
            $query->where('dept_id', $filters['dept_id']);
        }

        return $query->orderBy('org_id')->orderByDesc('id');
    }

    /**
     * 兜底值班医生：fallback_doctor_id 优先，未配置取该时刻当班人员第一人。
     *
     * @param  \Illuminate\Support\Collection<int, SysDutyQueue>  $queues
     * @return array<int, User>
     */
    private function fallbackDoctors($queues, Carbon $at): array
    {
        $configured = [];
        $pendingQueueIds = [];

        foreach ($queues as $queue) {
            if ($queue->fallback_doctor_id !== null) {
                $configured[(int) $queue->id] = (int) $queue->fallback_doctor_id;

                continue;
            }

            $pendingQueueIds[] = (int) $queue->id;
        }

        if ($pendingQueueIds !== []) {
            $shifts = SysDutyShift::query()
                ->whereIn('queue_id', $pendingQueueIds)
                ->onDutyAt($at)
                ->orderBy('start_at')
                ->get();

            foreach ($shifts as $shift) {
                $queueId = (int) $shift->queue_id;

                if (! isset($configured[$queueId]) && isset($shift->user_ids[0])) {
                    $configured[$queueId] = (int) $shift->user_ids[0];
                }
            }
        }

        if ($configured === []) {
            return [];
        }

        $users = User::query()
            ->select(['id', 'name', 'phone'])
            ->whereIn('id', array_values(array_unique($configured)))
            ->get()
            ->keyBy(fn (User $user) => (int) $user->id);

        $result = [];

        foreach ($configured as $queueId => $doctorId) {
            if (isset($users[$doctorId])) {
                $result[$queueId] = $users[$doctorId];
            }
        }

        return $result;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, SysDutyQueue>  $queues
     * @return array<int, string>
     */
    private function orgNames($queues): array
    {
        $ids = $queues->pluck('org_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();

        if ($ids === []) {
            return [];
        }

        return OrgOrganization::query()->whereIn('id', $ids)->pluck('name', 'id')
            ->map(fn ($name) => (string) $name)->all();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, SysDutyQueue>  $queues
     * @return array<int, string>
     */
    private function deptNames($queues): array
    {
        $ids = $queues->pluck('dept_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();

        if ($ids === []) {
            return [];
        }

        return OrgDepartment::query()->whereIn('id', $ids)->pluck('name', 'id')
            ->map(fn ($name) => (string) $name)->all();
    }

    /**
     * @param  array<int, array{userId: int, name: ?string, phone: ?string, shiftType: string}>  $onDuty
     * @param  array<int, string>  $orgNames
     * @param  array<int, string>  $deptNames
     * @return array<string, mixed>
     */
    private function present(
        SysDutyQueue $queue,
        array $onDuty,
        ?User $fallbackDoctor,
        array $orgNames,
        array $deptNames
    ): array {
        return [
            'id' => (string) $queue->id,
            'name' => $queue->name,
            'orgId' => $queue->org_id === null ? null : (string) $queue->org_id,
            'orgName' => $orgNames[(int) $queue->org_id] ?? null,
            'deptId' => $queue->dept_id === null ? null : (string) $queue->dept_id,
            'deptName' => $queue->dept_id === null ? null : ($deptNames[(int) $queue->dept_id] ?? null),
            'source' => $queue->source,
            'confirmLimitMinutes' => (int) $queue->confirm_limit_minutes,
            'onDuty' => array_map(fn (array $person) => [
                'userId' => (string) $person['userId'],
                'name' => $person['name'],
                'phone' => Masker::phone($person['phone']),
                'shiftType' => $person['shiftType'],
            ], $onDuty),
            'fallbackDoctor' => $fallbackDoctor === null ? null : [
                'doctorId' => (string) $fallbackDoctor->id,
                'name' => $fallbackDoctor->name,
                'phone' => Masker::phone($fallbackDoctor->phone),
            ],
            'adminUserIds' => array_map(
                fn ($id) => (string) $id,
                array_values(array_filter(array_map('intval', $queue->admin_user_ids ?? [])))
            ),
            'enabled' => (bool) $queue->enabled,
        ];
    }
}

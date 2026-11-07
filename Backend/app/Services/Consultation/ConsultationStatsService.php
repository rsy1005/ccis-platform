<?php

namespace App\Services\Consultation;

use App\Models\CstConsultation;
use App\Models\User;
use App\Support\Cache\CacheKey;
use App\Support\Cache\CacheStore;
use App\Support\Cache\CacheTtl;
use Illuminate\Support\Carbon;

/**
 * 会诊队列统计（接口文档 4.3.18）。
 *
 * 会诊状态计数与承接计数并列返回、互不推算：WAITING 与 PENDING 的口径
 * 不同（指定专家可同时计入两者，未指定专家可能只计承接）。
 *
 * 纯聚合，缓存 30 秒；scope=MINE 的缓存按用户隔离，测试环境直查避免缓存干扰。
 * 取消会诊是软删，统计必须带 withTrashed 才能把已取消单计入。
 */
class ConsultationStatsService
{
    private const CACHE_SECONDS = CacheTtl::THIRTY_SECONDS;

    /**
     * @return array<string, mixed>
     */
    public function stats(string $scope, User $operator): array
    {
        if (app()->environment('testing')) {
            return $this->compute($scope, $operator);
        }

        $key = CacheKey::statistics(
            'consultation-queue',
            $scope,
            $scope === 'MINE' ? (string) $operator->id : 'ALL'
        );

        /** @var array<string, mixed> $result */
        $result = CacheStore::remember(
            $key,
            self::CACHE_SECONDS,
            fn (): array => $this->compute($scope, $operator)
        );

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function compute(string $scope, User $operator): array
    {
        $query = CstConsultation::withTrashed()
            ->where('biz_category', 'CONSULT');

        if ($scope === 'MINE') {
            $query->where('assignee_id', (int) $operator->id);
        }

        $row = $query->selectRaw(
            "count(*) as total,
            sum(case when status = 'WAITING' then 1 else 0 end) as waiting_count,
            sum(case when status = 'ACCEPTED' then 1 else 0 end) as accepted_count,
            sum(case when status = 'IN_PROGRESS' then 1 else 0 end) as in_progress_count,
            sum(case when status = 'FINISHED' then 1 else 0 end) as finished_count,
            sum(case when status = 'CANCELLED' then 1 else 0 end) as cancelled_count,
            sum(case when assignment_status = 'PENDING'
                and status not in ('CANCELLED', 'FINISHED') then 1 else 0 end) as pending_count,
            sum(case when assignment_status = 'ACCEPTED' then 1 else 0 end) as assignment_accepted_count,
            sum(case when assignment_status = 'TRANSFERRING' then 1 else 0 end) as transferring_count,
            sum(case when assignment_status = 'PENDING' and sla_status = 'OVERDUE'
                then 1 else 0 end) as overdue_count,
            avg(case when accepted_at >= ?
                then extract(epoch from (accepted_at - created_at)) end) as avg_accept_seconds",
            [Carbon::now()->subDays(7)]
        )->first();

        return [
            'total' => $this->integer($row->total ?? null),
            'waitingCount' => $this->integer($row->waiting_count ?? null),
            'acceptedCount' => $this->integer($row->accepted_count ?? null),
            'inProgressCount' => $this->integer($row->in_progress_count ?? null),
            'finishedCount' => $this->integer($row->finished_count ?? null),
            'cancelledCount' => $this->integer($row->cancelled_count ?? null),
            'assignment' => [
                'pendingCount' => $this->integer($row->pending_count ?? null),
                'acceptedCount' => $this->integer($row->assignment_accepted_count ?? null),
                'transferringCount' => $this->integer($row->transferring_count ?? null),
                'overdueCount' => $this->integer($row->overdue_count ?? null),
                'avgAcceptSeconds' => $row->avg_accept_seconds === null
                    ? null
                    : (int) round((float) $row->avg_accept_seconds),
            ],
            'cachedAt' => Carbon::now()->format('Y-m-d H:i:s'),
        ];
    }

    private function integer(mixed $value): int
    {
        return $value === null ? 0 : (int) $value;
    }
}

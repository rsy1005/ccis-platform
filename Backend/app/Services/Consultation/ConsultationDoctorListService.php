<?php

namespace App\Services\Consultation;

use App\Models\SysDutyShift;
use App\Models\User;
use App\Support\Query\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * 可呼医生名录（接口文档 4.3.19）。
 *
 * 口径：启用状态的医生账号（sys_user.occupation=DOCTOR、status=ENABLED）；
 * 在线态按「当前时刻在任意值班班次名单内」实时计算，不落库、不调外部。
 * 轻量只读，机构/科室名称批量解析防 N+1。
 */
class ConsultationDoctorListService
{
    private const COLUMNS = ['id', 'name', 'job_title', 'org_id', 'dept_id'];

    public function __construct(
        private readonly ConsultationNameLookup $names,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function paginate(array $filters, int $pageNum, int $pageSize): array
    {
        /** @var LengthAwarePaginator<User> $paginator */
        $paginator = $this->baseQuery($filters)
            ->orderBy('id')
            ->paginate($pageSize, self::COLUMNS, 'page', $pageNum);

        $users = collect($paginator->items());
        $orgNames = $this->names->organizations($users->pluck('org_id')->all());
        $deptNames = $this->names->departments($users->pluck('dept_id')->all());
        $onDuty = $this->onDutyUserIds();

        return [
            'pageNum' => (int) $paginator->currentPage(),
            'pageSize' => (int) $paginator->perPage(),
            'total' => (int) $paginator->total(),
            'list' => $users
                ->map(fn (User $user) => $this->presentRow($user, $orgNames, $deptNames, $onDuty))
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function baseQuery(array $filters): Builder
    {
        $query = User::query()
            ->select(self::COLUMNS)
            ->where('occupation', 'DOCTOR')
            ->where('status', 'ENABLED');

        if (! empty($filters['org_id'])) {
            $query->where('org_id', (int) $filters['org_id']);
        }

        if (! empty($filters['dept_id'])) {
            $query->where('dept_id', (int) $filters['dept_id']);
        }

        $keyword = LikePattern::contains($filters['keyword'] ?? null);

        if ($keyword !== null) {
            $query->where('name', 'like', $keyword);
        }

        return $query;
    }

    /**
     * 当前时刻当班的医生 ID 集合（任意队列班次命中即在线）。
     *
     * @return array<int, int>
     */
    private function onDutyUserIds(): array
    {
        $shifts = SysDutyShift::query()
            ->onDutyAt(Carbon::now())
            ->get(['user_ids']);

        return $shifts
            ->flatMap(fn (SysDutyShift $shift) => array_map('intval', $shift->user_ids ?? []))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $orgNames
     * @param  array<int, string>  $deptNames
     * @param  array<int, int>  $onDuty
     * @return array<string, mixed>
     */
    private function presentRow(User $user, array $orgNames, array $deptNames, array $onDuty): array
    {
        return [
            'userId' => (string) $user->id,
            'name' => $user->name,
            'jobTitle' => $user->job_title,
            'orgId' => $user->org_id === null ? null : (string) $user->org_id,
            'orgName' => $user->org_id === null ? null : ($orgNames[(int) $user->org_id] ?? null),
            'deptId' => $user->dept_id === null ? null : (string) $user->dept_id,
            'deptName' => $user->dept_id === null ? null : ($deptNames[(int) $user->dept_id] ?? null),
            'online' => in_array((int) $user->id, $onDuty, true),
        ];
    }
}

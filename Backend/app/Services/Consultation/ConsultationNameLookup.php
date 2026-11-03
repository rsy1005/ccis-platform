<?php

namespace App\Services\Consultation;

use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\SysDutyQueue;
use App\Models\User;

/**
 * 会诊展示用名称批量解析。
 *
 * 列表每页 20 行，逐个查机构/科室/医生名称就是 N+1；
 * 这里统一「收集 ID → 一次 whereIn → 返回 id=>name 映射」，
 * 列表与详情共用，避免各 Service 各写一份。
 */
class ConsultationNameLookup
{
    /**
     * @param  array<int, int|string|null>  $ids
     * @return array<int, string>
     */
    public function organizations(array $ids): array
    {
        $ids = $this->normalize($ids);

        if ($ids === []) {
            return [];
        }

        return OrgOrganization::query()
            ->whereIn('id', $ids)
            ->pluck('name', 'id')
            ->map(fn ($name) => (string) $name)
            ->all();
    }

    /**
     * @param  array<int, int|string|null>  $ids
     * @return array<int, string>
     */
    public function departments(array $ids): array
    {
        $ids = $this->normalize($ids);

        if ($ids === []) {
            return [];
        }

        return OrgDepartment::query()
            ->whereIn('id', $ids)
            ->pluck('name', 'id')
            ->map(fn ($name) => (string) $name)
            ->all();
    }

    /**
     * @param  array<int, int|string|null>  $ids
     * @return array<int, string>
     */
    public function queues(array $ids): array
    {
        $ids = $this->normalize($ids);

        if ($ids === []) {
            return [];
        }

        return SysDutyQueue::query()
            ->whereIn('id', $ids)
            ->pluck('name', 'id')
            ->map(fn ($name) => (string) $name)
            ->all();
    }

    /**
     * 医生/用户：返回模型以便取姓名与电话（兜底联系人要脱敏展示手机号）。
     *
     * @param  array<int, int|string|null>  $ids
     * @return array<int, User>
     */
    public function users(array $ids): array
    {
        $ids = $this->normalize($ids);

        if ($ids === []) {
            return [];
        }

        return User::query()
            ->select(['id', 'name', 'phone'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy(fn (User $user) => (int) $user->id)
            ->all();
    }

    /**
     * @param  array<int, int|string|null>  $ids
     * @return array<int, int>
     */
    private function normalize(array $ids): array
    {
        return array_values(array_unique(array_filter(
            array_map(fn ($id) => $id === null || $id === '' ? null : (int) $id, $ids),
            fn (?int $id) => $id !== null
        )));
    }
}

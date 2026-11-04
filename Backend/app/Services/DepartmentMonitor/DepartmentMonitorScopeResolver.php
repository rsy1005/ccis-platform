<?php

namespace App\Services\DepartmentMonitor;

use App\Enums\Org\DepartmentStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;

/**
 * 科室监控作用域解析（接口文档 02 §4.2）。
 *
 * 只在这里校验 orgId/deptId 是否存在、科室是否可用、科室是否属于所选机构；
 * 各 Service 不再各自判断，避免同一 ID 在不同接口得到不同结果。
 *
 * 只传 deptId 时，作用域机构取该科室当前所属机构，用于排除跨机构历史脏数据。
 */
class DepartmentMonitorScopeResolver
{
    /**
     * @throws BusinessException 机构不存在 404 / 科室不存在或已停用 404 / 科室不属于所选机构 422
     */
    public function resolve(?string $orgId, ?string $deptId): DepartmentMonitorScope
    {
        if ($orgId !== null && ! $this->orgExists($orgId)) {
            throw $this->notFound('机构不存在');
        }

        if ($deptId === null) {
            return new DepartmentMonitorScope($orgId, null);
        }

        $dept = OrgDepartment::query()->find($deptId);

        if ($dept === null) {
            throw $this->notFound('科室不存在');
        }

        if ($dept->status !== DepartmentStatus::ENABLED->value) {
            throw $this->notFound('科室已停用');
        }

        if ($orgId !== null && (string) $dept->org_id !== $orgId) {
            throw new BusinessException(
                '科室不属于所选机构',
                ResponseCode::PARAM_ERROR,
                null,
                ResponseCode::PARAM_ERROR->httpStatus(),
            );
        }

        if ($orgId === null && ! $this->orgExists((string) $dept->org_id)) {
            throw $this->notFound('机构不存在');
        }

        return new DepartmentMonitorScope($orgId ?? (string) $dept->org_id, $deptId);
    }

    private function orgExists(string $orgId): bool
    {
        return OrgOrganization::query()->whereKey($orgId)->exists();
    }

    private function notFound(string $message): BusinessException
    {
        return new BusinessException(
            $message,
            ResponseCode::DATA_NOT_FOUND,
            null,
            ResponseCode::DATA_NOT_FOUND->httpStatus(),
        );
    }
}

<?php

namespace App\Services\Org;

use App\Enums\Org\DepartmentStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\OrgDepartment;
use App\Services\Audit\OperationLogService;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 启用/停用科室（PUT /api/v1/departments/{id}/status，接口文档 06 §4.13.2）。
 *
 * 停用只置 status=DISABLED，不删除记录、不清理成员与历史业务；
 * 停用前由 DepartmentDisableGuard 校验成员/床位/进行中业务；
 * 重复提交同一目标状态幂等，不更新 updated_at。
 */
class DepartmentStatusService
{
    public function __construct(
        private readonly DepartmentDisableGuard $guard,
        private readonly OperationLogService $audit
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toggle(string $id, string $targetStatus): array
    {
        $target = DepartmentStatus::from($targetStatus);

        return DB::transaction(function () use ($id, $target) {
            $dept = OrgDepartment::query()->lockForUpdate()->find((int) $id);

            if ($dept === null) {
                throw new BusinessException('科室不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            $from = $dept->status;

            // 幂等：已是目标状态时直接返回，updatedAt 保持原值
            if ($from === $target->value) {
                return $this->format($dept);
            }

            if (! $target->isEnabled()) {
                $this->guard->assertDisableable($dept);
            }

            $dept->status = $target->value;
            $dept->updated_by = RequestContext::userId();
            $dept->save();

            $this->audit->record('ORG_DEPARTMENT', 'DEPARTMENT_STATUS', [
                'deptId' => (string) $dept->id,
                'name' => $dept->name,
                'fromStatus' => $from,
                'toStatus' => $target->value,
            ]);

            Log::channel('business')->info('切换科室状态', [
                'deptId' => $dept->id,
                'fromStatus' => $from,
                'toStatus' => $target->value,
                'operatorId' => RequestContext::userId(),
            ]);

            return $this->format($dept);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function format(OrgDepartment $dept): array
    {
        return [
            'id' => (string) $dept->id,
            'orgId' => (string) $dept->org_id,
            'name' => $dept->name,
            'status' => $dept->status,
            'updatedAt' => $dept->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}

<?php

namespace App\Services\Org;

use App\Enums\Org\DepartmentStatus;

/**
 * 停用科室（DELETE /api/v1/departments/{id}，接口文档 06 §4.13.1 / 03 §4.5.5）。
 *
 * 与状态接口同口径：只置 status=DISABLED，不删除记录；
 * 复用 DepartmentStatusService，保证前置校验与审计完全一致。
 */
class DeleteDepartmentService
{
    public function __construct(private readonly DepartmentStatusService $statusService) {}

    /**
     * @return array<string, mixed>
     */
    public function delete(string $id): array
    {
        return $this->statusService->toggle($id, DepartmentStatus::DISABLED->value);
    }
}

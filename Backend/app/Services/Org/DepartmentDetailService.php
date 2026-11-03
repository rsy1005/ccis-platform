<?php

namespace App\Services\Org;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\OrgDepartment;

/**
 * 科室详情（GET /api/v1/departments/{id}，接口文档 06 §4.13.1 / 03 §4.5.3）。
 *
 * 返回基础字段 + description + version，不含成员列表。
 */
class DepartmentDetailService
{
    /**
     * @return array<string, mixed>
     */
    public function show(string $id): array
    {
        $dept = OrgDepartment::query()
            ->with(['org:id,name', 'chief:id,name'])
            ->find((int) $id);

        if ($dept === null) {
            throw new BusinessException('科室不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        return $this->format($dept);
    }

    /**
     * 详情形状（新增/修改成功后复用）。
     *
     * @return array<string, mixed>
     */
    public function format(OrgDepartment $dept): array
    {
        return [
            'id' => (string) $dept->id,
            'orgId' => (string) $dept->org_id,
            'orgName' => $dept->org?->name,
            'name' => $dept->name,
            'code' => $dept->code,
            'type' => $dept->type,
            'chiefId' => $dept->chief_id ? (string) $dept->chief_id : null,
            'chiefName' => $dept->chief?->name,
            'isPublic' => (bool) $dept->is_public,
            'isWorkUnit' => (bool) $dept->is_work_unit,
            'memberCount' => (int) $dept->member_count,
            'sortNo' => (int) $dept->sort_no,
            'status' => $dept->status,
            'description' => $dept->description,
            'version' => (int) $dept->version,
            'createdAt' => $dept->created_at?->format('Y-m-d H:i:s'),
            'updatedAt' => $dept->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}

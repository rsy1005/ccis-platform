<?php

namespace App\Services\Org;

use App\Enums\Org\DepartmentStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 新增科室（POST /api/v1/orgs/{orgId}/departments，接口文档 06 §4.13.1 / 03 §4.5.2）。
 *
 * code 在机构内唯一（uk_org_department_code），创建后不可修改；
 * orgId 由路径确定，不支持跨机构创建后的迁移。
 */
class CreateDepartmentService
{
    public function __construct(private readonly DepartmentDetailService $presenter) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function create(string $orgId, array $payload): array
    {
        return DB::transaction(function () use ($orgId, $payload) {
            $org = OrgOrganization::query()->find((int) $orgId);

            if ($org === null) {
                throw new BusinessException('所属机构不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            $code = $this->normalizeCode($payload['code'] ?? null);
            $this->assertCodeAvailable((int) $org->id, $code);

            $dept = OrgDepartment::create([
                'org_id' => $org->id,
                'name' => $payload['name'],
                'code' => $code,
                'type' => $payload['type'],
                'chief_id' => $payload['chiefId'] ?? null,
                'is_public' => $payload['isPublic'],
                'is_work_unit' => $payload['isWorkUnit'],
                'sort_no' => $payload['sortNo'] ?? 0,
                'description' => $payload['description'] ?? null,
                'status' => DepartmentStatus::ENABLED->value,
                'version' => 0,
                'created_by' => RequestContext::userId(),
                'updated_by' => RequestContext::userId(),
            ]);

            Log::channel('business')->info('新增科室', [
                'deptId' => $dept->id,
                'orgId' => $org->id,
                'name' => $dept->name,
                'creatorId' => RequestContext::userId(),
            ]);

            return $this->presenter->format($dept->fresh(['org', 'chief']));
        });
    }

    private function normalizeCode(?string $code): ?string
    {
        $code = $code === null ? null : trim($code);

        return $code === '' ? null : $code;
    }

    /**
     * 机构内编码唯一（仅比较未删除记录，与唯一索引口径一致）。
     */
    private function assertCodeAvailable(int $orgId, ?string $code): void
    {
        if ($code === null) {
            return;
        }

        $exists = OrgDepartment::query()
            ->where('org_id', $orgId)
            ->where('code', $code)
            ->exists();

        if ($exists) {
            throw new BusinessException(
                "科室编码 {$code} 已被占用",
                ResponseCode::DATA_DUPLICATED,
                null,
                409
            );
        }
    }
}

<?php

namespace App\Services\Org;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\OrgDepartment;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 修改科室（PUT /api/v1/departments/{id}，接口文档 06 §4.13.1 / 03 §4.5.4）。
 *
 * 白名单只允许 name/type/chiefId/isPublic/isWorkUnit/sortNo/description；
 * code、orgId 不可改；version 走乐观锁，不一致返回 409 30008。
 */
class UpdateDepartmentService
{
    /** 可维护字段：接口驼峰名 => 库列名 */
    private const UPDATABLE = [
        'name' => 'name',
        'type' => 'type',
        'chiefId' => 'chief_id',
        'isPublic' => 'is_public',
        'isWorkUnit' => 'is_work_unit',
        'sortNo' => 'sort_no',
        'description' => 'description',
    ];

    public function __construct(private readonly DepartmentDetailService $presenter) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function update(string $id, array $payload): array
    {
        return DB::transaction(function () use ($id, $payload) {
            $dept = OrgDepartment::query()->lockForUpdate()->find((int) $id);

            if ($dept === null) {
                throw new BusinessException('科室不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            if ((int) $payload['version'] !== (int) $dept->version) {
                throw new BusinessException(
                    '科室信息已被他人修改，请刷新后重试',
                    ResponseCode::DATA_VERSION_CONFLICT,
                    null,
                    409
                );
            }

            foreach (self::UPDATABLE as $camel => $column) {
                if (array_key_exists($camel, $payload)) {
                    $dept->{$column} = $payload[$camel];
                }
            }

            $dept->version = (int) $dept->version + 1;
            $dept->updated_by = RequestContext::userId();
            $dept->save();

            Log::channel('business')->info('修改科室', [
                'deptId' => $dept->id,
                'version' => $dept->version,
                'updaterId' => RequestContext::userId(),
            ]);

            return $this->presenter->format($dept->fresh(['org', 'chief']));
        });
    }
}

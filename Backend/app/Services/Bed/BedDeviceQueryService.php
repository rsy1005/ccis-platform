<?php

namespace App\Services\Bed;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\Bed;
use App\Support\Context\RequestContext;
use App\Support\PageResult;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 床位绑定设备查询服务（接口文档 3.4 床位监控）。
 *
 * 查询口径：
 *   - 先确认床位存在（未删除即可，不要求 is_effective，停用床位仍可查看其设备）；
 *   - 设备按 dev_device.bed_id 过滤，status / type 均为精确匹配的可选过滤；
 *   - 机构 / 科室名称用 leftJoin 关联：机构或科室被软删只是标记位，
 *     SQL 层不自动过滤行，leftJoin 保证设备行不因机构科室缺失而丢失，
 *     此时 orgName / deptName 为 null；
 *   - 按 dev_device.id 升序返回，保证分页翻页结果稳定。
 */
class BedDeviceQueryService
{
    /**
     * 床位绑定设备列表（接口文档 4.3.8）。
     *
     * @param  array{id?: mixed, status?: string|null, type?: string|null, pageNum?: int, pageSize?: int}  $filters
     * @return array{pageNum: int, pageSize: int, total: int, list: array}
     */
    public function listByBed(string $bedId, array $filters): array
    {
        $this->ensureBedExists($bedId);

        $paginator = $this->baseQuery($bedId)
            ->when($filters['status'] ?? null, fn (Builder $query, string $value) => $query->where('dev_device.status', $value))
            ->when($filters['type'] ?? null, fn (Builder $query, string $value) => $query->where('dev_device.device_type', $value))
            ->orderBy('dev_device.id')
            ->paginate(
                max(1, (int) ($filters['pageSize'] ?? 20)),
                ['*'],
                'page',
                max(1, (int) ($filters['pageNum'] ?? 1))
            );

        // 分页结构组装前先把行数据映射为契约字段（device_code→code 等）
        $paginator->getCollection()->transform(fn (object $row) => $this->toContract($row));

        Log::channel('business')->info('床位绑定设备查询', [
            'trace_id' => RequestContext::traceId(),
            'bed_id' => $bedId,
            'status' => $filters['status'] ?? null,
            'type' => $filters['type'] ?? null,
            'total' => (int) $paginator->total(),
        ]);

        return PageResult::from($paginator);
    }

    /**
     * 床位存在性校验：软删的全局作用域会自动排除已删除床位。
     */
    private function ensureBedExists(string $bedId): void
    {
        if (! Bed::query()->whereKey($bedId)->exists()) {
            throw new BusinessException(
                '床位不存在',
                ResponseCode::DATA_NOT_FOUND,
                null,
                ResponseCode::DATA_NOT_FOUND->httpStatus()
            );
        }
    }

    /**
     * 设备 + 机构科室名称的基础查询（select 最小字段集，禁 select *）。
     *
     * 查询构造器不走 Eloquent 的 SoftDeletes 全局作用域，
     * 软删过滤需显式 whereNull deleted_at。
     */
    private function baseQuery(string $bedId): Builder
    {
        return DB::table('dev_device')
            ->leftJoin('org_organization', 'dev_device.org_id', '=', 'org_organization.id')
            ->leftJoin('org_department', 'dev_device.dept_id', '=', 'org_department.id')
            ->where('dev_device.bed_id', $bedId)
            ->whereNull('dev_device.deleted_at')
            ->select([
                'dev_device.id',
                'dev_device.device_code',
                'dev_device.name',
                'dev_device.device_type',
                'dev_device.status',
                'dev_device.collection_status',
                'org_organization.name as org_name',
                'org_department.name as dept_name',
            ]);
    }

    /**
     * 数据库字段名转接口契约命名（4.3.8）：code / type / orgName / deptName。
     *
     * @return array{id: string, code: mixed, name: mixed, type: mixed, orgName: mixed, deptName: mixed, status: mixed, collectionStatus: mixed}
     */
    private function toContract(object $row): array
    {
        return [
            'id' => (string) $row->id,
            'code' => $row->device_code,
            'name' => $row->name,
            'type' => $row->device_type,
            'orgName' => $row->org_name,
            'deptName' => $row->dept_name,
            'status' => $row->status,
            'collectionStatus' => $row->collection_status,
        ];
    }
}

<?php

namespace App\Services\Warning;

use App\Enums\DeviceCollectionStatus;
use App\Enums\DeviceType;
use App\Enums\WarningStatus;
use App\Http\Requests\Warning\WarningDepartmentDetailRequest;
use App\Models\DevDevice;
use App\Models\OrgDepartment;
use App\Models\WrnWarning;
use App\Services\Warning\Concerns\MapsWarningRow;
use App\Support\PageResult;
use App\Support\Query\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * 科室监控（接口文档 02 §4.2）。
 *
 * §4.2.1 科室维度汇总：按科室聚合预警总数 / 待处置 / 处理中 / 已闭环 / 超时数；
 * §4.2.2 单科室预警明细：复用台账行映射，按科室过滤分页返回；
 * §4.2.3 科室摄像头清单：读设备镜像 dev_device（只读，不进 OSS），拉流地址
 * 沿用床旁设备 streamUrl 短时效现签口径，超时预警统一取触发超 24h 未结束。
 */
class WarningDepartmentService
{
    use MapsWarningRow;

    /** 超时预警判定：触发后 24 小时仍未结束 */
    private const OVERDUE_HOURS = 24;

    /**
     * §4.2.1 科室维度汇总（按预警数倒序）。
     *
     * @return array<int, array<string, mixed>>
     */
    public function departments(): array
    {
        $overdueBefore = now()->subHours(self::OVERDUE_HOURS);

        $rows = WrnWarning::query()
            ->whereNotNull('dept_id')
            ->selectRaw(
                'dept_id, COUNT(*) AS total, '
                .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS pending, '
                .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS processing, '
                .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS closed, '
                .'SUM(CASE WHEN status NOT IN (?, ?) AND triggered_at < ? THEN 1 ELSE 0 END) AS overdue',
                [
                    WarningStatus::PENDING->value,
                    WarningStatus::PROCESSING->value,
                    WarningStatus::HANDLED->value,
                    WarningStatus::HANDLED->value,
                    WarningStatus::IGNORED->value,
                    $overdueBefore,
                ]
            )
            ->groupBy('dept_id')
            ->orderByDesc('total')
            ->get();

        $names = $this->departmentNames($rows->pluck('dept_id')->all());

        return $rows->map(function (WrnWarning $row) use ($names): array {
            $deptId = (int) $row->getAttribute('dept_id');

            return [
                'deptId' => (string) $deptId,
                'deptName' => $names[$deptId] ?? null,
                'total' => (int) $row->getAttribute('total'),
                'pending' => (int) $row->getAttribute('pending'),
                'processing' => (int) $row->getAttribute('processing'),
                'closed' => (int) $row->getAttribute('closed'),
                'overdue' => (int) $row->getAttribute('overdue'),
            ];
        })->all();
    }

    /**
     * §4.2.2 单科室预警明细（分页 + 状态筛选 + 关键字）。
     *
     * @return array{pageNum: int, pageSize: int, total: int, list: array, deptId: string, deptName: ?string}
     */
    public function detail(int $deptId, WarningDepartmentDetailRequest $request): array
    {
        $query = WrnWarning::query()
            ->select([
                'id', 'warning_no', 'severity', 'category', 'warning_name',
                'patient_id', 'org_id', 'dept_id', 'bed_no', 'trigger_metric',
                'status', 'handler_name',
                'triggered_at', 'handled_at', 'version', 'updated_at',
            ])
            ->with([
                'patient:id,name,gender,age',
                'organization:id,name',
                'department:id,name',
            ])
            ->where('dept_id', $deptId);

        $status = $request->input('status');
        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        $pattern = LikePattern::contains($request->keyword());
        if ($pattern !== null) {
            $query->where(function (Builder $q) use ($pattern): void {
                $q->where('warning_no', 'like', $pattern)
                    ->orWhere('warning_name', 'like', $pattern)
                    ->orWhereHas('patient', fn (Builder $patient) => $patient->where('name', 'like', $pattern));
            });
        }

        $query->orderByDesc('triggered_at')->orderByDesc('id');

        $pagination = $request->paginationData();
        $paginator = $query->paginate($pagination['pageSize'], ['*'], 'pageNum', $pagination['pageNum']);

        $result = PageResult::from($paginator);
        $result['list'] = array_map(
            fn (WrnWarning $warning) => $this->mapLedgerRow($warning),
            $paginator->items()
        );
        $result['deptId'] = (string) $deptId;
        $result['deptName'] = $paginator->isEmpty()
            ? ($this->departmentNames([$deptId])[$deptId] ?? null)
            : ($result['list'][0]['deptName'] ?? null);

        return $result;
    }

    /**
     * §4.2.3 科室摄像头清单（含短时效拉流地址）。
     *
     * 在线判定沿用床旁设备口径：collection_status = COLLECTING；
     * playUrl / expireAt 取设备台账当前短时效地址，不做二次签名。
     *
     * @return array{deptId: string, updatedAt: string, cameras: array<int, array<string, mixed>>}
     */
    public function cameras(int $deptId): array
    {
        $devices = DevDevice::query()
            ->where('dept_id', $deptId)
            ->where('device_type', DeviceType::CAMERA)
            ->orderBy('id')
            ->get(['id', 'device_code', 'name', 'collection_status', 'stream_url', 'stream_expire_at']);

        return [
            'deptId' => (string) $deptId,
            'updatedAt' => Carbon::now()->format('Y-m-d H:i:s'),
            'cameras' => $devices->map(fn (DevDevice $device): array => [
                'cameraId' => $device->device_code,
                'cameraName' => $device->name,
                'online' => $device->collection_status === DeviceCollectionStatus::COLLECTING,
                'playUrl' => $device->stream_url,
                'expireAt' => $device->stream_expire_at?->format('Y-m-d H:i:s'),
            ])->all(),
        ];
    }

    /**
     * 批量取科室名称。
     *
     * @param  array<int, int>  $deptIds
     * @return array<int, string>
     */
    private function departmentNames(array $deptIds): array
    {
        $names = OrgDepartment::query()
            ->whereIn('id', $deptIds)
            ->pluck('name', 'id');

        return $names->map(fn ($name) => (string) $name)->all();
    }
}

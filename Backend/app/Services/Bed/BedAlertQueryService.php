<?php

namespace App\Services\Bed;

use App\Models\BedAlert;
use App\Support\Context\RequestContext;
use App\Support\PageResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * 危重事件告警查询服务（接口文档 3.4 床位监控）。
 *
 * 查询口径：
 *   - 告警行一律返回，宁可显示 null 也不丢行：patientName / bedNo 用
 *     带软删过滤的 leftJoin 取名，患者或床位已软删/不存在时输出 null；
 *   - status 只按业务口径四值过滤（历史遗留急救流程值不进业务查询）；
 *   - 日期范围落在 triggered_at：startDate 取当天 00:00:00 起，
 *     endDate 取当天 23:59:59 止（闭区间，当天触发的告警包含在内）；
 *   - 排序固定 triggered_at desc, id desc。
 */
class BedAlertQueryService
{
    /**
     * 危重事件告警分页查询（接口文档 4.3.6）。
     *
     * @param  array{deptId?: string, orgId?: string, level?: string, status?: string, startDate?: string, endDate?: string, pageNum: int, pageSize: int}  $filters
     * @return array{pageNum: int, pageSize: int, total: int, list: array}
     */
    public function list(array $filters): array
    {
        $paginator = $this->baseQuery($filters)
            ->orderByDesc('bed_alert.triggered_at')
            ->orderByDesc('bed_alert.id')
            ->paginate(perPage: $filters['pageSize'], page: $filters['pageNum'])
            ->through(fn ($row) => $this->formatRow($row));

        Log::channel('business')->info('危重事件告警查询', [
            'trace_id' => RequestContext::traceId(),
            'filters' => $filters,
            'total' => $paginator->total(),
        ]);

        return PageResult::from($paginator);
    }

    /**
     * 带过滤条件的基础查询（按需最小字段集，患者/床号经 leftJoin 补齐）。
     *
     * @param  array{deptId?: string, orgId?: string, level?: string, status?: string, startDate?: string, endDate?: string, pageNum: int, pageSize: int}  $filters
     */
    private function baseQuery(array $filters): Builder
    {
        return BedAlert::query()
            ->leftJoin('pat_patient', function ($join) {
                // 患者已软删时不再取名，告警行本身保留
                $join->on('pat_patient.id', '=', 'bed_alert.patient_id')
                    ->whereNull('pat_patient.deleted_at');
            })
            ->leftJoin('bed_bed', function ($join) {
                // 床位已软删时不再取床号，告警行本身保留
                $join->on('bed_bed.id', '=', 'bed_alert.bed_id')
                    ->whereNull('bed_bed.deleted_at');
            })
            ->select([
                'bed_alert.id',
                'bed_alert.alert_type',
                'bed_alert.level',
                'bed_alert.patient_id',
                'bed_alert.trigger_value',
                'bed_alert.status',
                'bed_alert.triggered_at',
                'bed_alert.handled_at',
                'bed_alert.description',
                'pat_patient.name as patient_name',
                'bed_bed.bed_no',
            ])
            ->when($filters['deptId'] ?? null, fn ($query, $value) => $query->where('bed_alert.dept_id', $value))
            ->when($filters['orgId'] ?? null, fn ($query, $value) => $query->where('bed_alert.org_id', $value))
            ->when($filters['level'] ?? null, fn ($query, $value) => $query->where('bed_alert.level', $value))
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('bed_alert.status', $value))
            ->when($filters['startDate'] ?? null, function ($query, $value) {
                $query->where('bed_alert.triggered_at', '>=', Carbon::parse($value)->startOfDay());
            })
            ->when($filters['endDate'] ?? null, function ($query, $value) {
                $query->where('bed_alert.triggered_at', '<=', Carbon::parse($value)->endOfDay());
            });
    }

    /**
     * 单行转接口结构：ID 一律字符串（ApiSerializes 只对模型生效，
     * 这里直接拼数组，需自行处理），时间统一 Y-m-d H:i:s。
     *
     * @return array{id: string, alertType: ?string, level: ?string, patientId: ?string, patientName: ?string, bedNo: ?string, triggerValue: ?string, status: ?string, triggeredAt: ?string, handledAt: ?string, description: ?string}
     */
    private function formatRow(BedAlert $row): array
    {
        return [
            'id' => (string) $row->id,
            'alertType' => $row->alert_type,
            'level' => $row->level,
            'patientId' => $row->patient_id !== null ? (string) $row->patient_id : null,
            'patientName' => $row->patient_name,
            'bedNo' => $row->bed_no,
            'triggerValue' => $row->trigger_value,
            'status' => $row->status,
            'triggeredAt' => $row->triggered_at?->format('Y-m-d H:i:s'),
            'handledAt' => $row->handled_at?->format('Y-m-d H:i:s'),
            'description' => $row->description,
        ];
    }
}

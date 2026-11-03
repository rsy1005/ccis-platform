<?php

namespace App\Services\Bed;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\Bed;
use App\Models\BedAdmission;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 床位监护详情查询服务（接口文档 4.3.5）。
 *
 * /critical、/beds 与基层监护三个页面共用。
 * camera 块来自床旁设备台账 dev_device（device_type=CAMERA、床位绑定，
 * 一床一路，决议 Q16）；devices[] 为绑定设备只读列表。
 * 体征 vitals 取 bed_admission 的 latest_* 快照列（明细在 clin_vital）。
 */
class BedDetailQueryService
{
    /** 摄像头设备类型（dev_device.device_type，无 CHECK 约束，文档口径） */
    private const CAMERA_TYPE = 'CAMERA';

    /**
     * 床位监护详情（4.3.5）。
     *
     * @return array<string, mixed>
     */
    public function detail(string $id): array
    {
        $bed = $this->findBed($id);

        if ($bed === null) {
            // 构造器默认 httpStatus=400，数据不存在需显式传 404 映射
            throw new BusinessException('床位不存在', ResponseCode::DATA_NOT_FOUND, null, ResponseCode::DATA_NOT_FOUND->httpStatus());
        }

        $admission = BedAdmission::query()
            ->where('bed_id', $bed->id)
            ->where('status', BedAdmission::STATUS_ACTIVE)
            ->with('patient')
            ->first();

        $devices = $this->boundDevices((int) $bed->id);
        $camera = $devices->firstWhere('device_type', self::CAMERA_TYPE);

        Log::channel('business')->info('床位监护详情查询', [
            'trace_id' => RequestContext::traceId(),
            'bed_id' => $bed->id,
            'has_admission' => $admission !== null,
            'device_count' => $devices->count(),
        ]);

        return [
            'bedId' => (string) $bed->id,
            'bedNo' => $bed->bed_no,
            'bedStatus' => $bed->bed_status,
            'patient' => $this->patientBlock($admission),
            'camera' => $this->cameraBlock($camera),
            'devices' => $devices->map(fn (object $device) => [
                'code' => $device->device_code,
                'name' => $device->name,
                'type' => $device->device_type,
                'collectionStatus' => $device->collection_status,
            ])->values()->all(),
            'vitals' => $this->vitalsBlock($admission),
            'updatedAt' => $bed->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 床位行（含机构/科室名称）；left join 主数据，缺失时名称为 null。
     */
    private function findBed(string $id): ?object
    {
        return Bed::query()
            ->leftJoin('org_department as od', fn ($join) => $join->on('od.id', '=', 'bed_bed.dept_id')->whereNull('od.deleted_at'))
            ->leftJoin('org_organization as oo', fn ($join) => $join->on('oo.id', '=', 'bed_bed.org_id')->whereNull('oo.deleted_at'))
            ->where('bed_bed.id', $id)
            ->selectRaw('bed_bed.id, bed_bed.bed_no, bed_bed.bed_status, bed_bed.dept_id, bed_bed.updated_at, od.name as dept_name, oo.name as hospital_name')
            ->first();
    }

    /**
     * 绑定设备的只读列表（含摄像头）。
     *
     * 直接查表而非模型：dev_device 模型与业务归设备接口所有，此处仅读。
     */
    private function boundDevices(int $bedId): \Illuminate\Support\Collection
    {
        return DB::table('dev_device')
            ->where('bed_id', $bedId)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get(['device_code', 'name', 'device_type', 'collection_status', 'stream_url', 'stream_expire_at']);
    }

    /** 在床患者摘要（无在院记录返回 null） */
    private function patientBlock(?BedAdmission $admission): ?array
    {
        if ($admission === null) {
            return null;
        }

        return [
            'id' => $admission->patient_id !== null ? (string) $admission->patient_id : null,
            'name' => $admission->patient?->name,
            'gender' => $admission->patient?->gender,
            'age' => $admission->patient?->age,
            'diagnosis' => $admission->diagnosis,
            'severity' => $admission->severity,
        ];
    }

    /**
     * 摄像头块（一床一路；无绑定摄像头返回 null）。
     *
     * playUrl/expireAt 取设备台账的当前短时效地址；online 暂以
     * collection_status=COLLECTING 代理，设备在线判定待设备模块落地后校正。
     */
    private function cameraBlock(?object $camera): ?array
    {
        if ($camera === null) {
            return null;
        }

        return [
            'cameraId' => $camera->device_code,
            'cameraName' => $camera->name,
            'online' => $camera->collection_status === 'COLLECTING',
            'playUrl' => $camera->stream_url,
            'expireAt' => $camera->stream_expire_at !== null
                ? date('Y-m-d H:i:s', strtotime($camera->stream_expire_at))
                : null,
        ];
    }

    /** 当前体征（latest_* 快照列；无在院记录返回 null） */
    private function vitalsBlock(?BedAdmission $admission): ?array
    {
        if ($admission === null) {
            return null;
        }

        return [
            'hr' => $admission->latest_hr,
            'spo2' => $admission->latest_spo2,
            'rr' => $admission->latest_rr,
            'temp' => $admission->latest_temp !== null ? (float) $admission->latest_temp : null,
            'nibp' => $admission->latest_nibp,
            'news' => $admission->latest_news_score,
            'measuredAt' => $admission->latest_vital_at?->format('Y-m-d H:i:s'),
        ];
    }
}

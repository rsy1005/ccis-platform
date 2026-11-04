<?php

namespace App\Services\GrassrootsMonitor;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Support\Security\Masker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 住院监护详情查询服务（接口文档 02 §4.6.3）。
 *
 * 结构与床位监护详情（4.3.5）对齐：camera 块来自 dev_device
 * （device_type=CAMERA、按住院记录的床位绑定，一床一路，决议 Q16）；
 * devices[] 为绑定设备只读列表；体征取 bed_admission 的 latest_* 快照列。
 * 不返回分类记录与体征时序（依次走 4.6.4、4.6.5）。
 */
class GrassrootsMonitorAdmissionDetailService
{
    /** 摄像头设备类型（dev_device.device_type，无 CHECK 约束，文档口径） */
    private const CAMERA_TYPE = 'CAMERA';

    /**
     * @return array<string, mixed>
     */
    public function detail(string $admissionId): array
    {
        $admission = $this->findAdmission($admissionId);

        if ($admission === null) {
            // 构造器默认 httpStatus=400，数据不存在需显式传 404 映射
            throw new BusinessException('住院记录不存在', ResponseCode::DATA_NOT_FOUND, null, ResponseCode::DATA_NOT_FOUND->httpStatus());
        }

        $devices = $this->boundDevices((int) $admission->bed_id);
        $camera = $devices->firstWhere('device_type', self::CAMERA_TYPE);

        Log::channel('business')->info('住院监护详情查询', [
            'trace_id' => request()->attributes->get('trace_id'),
            'admission_id' => $admission->id,
            'device_count' => $devices->count(),
        ]);

        return [
            'admissionId' => (string) $admission->id,
            'admissionNo' => $admission->admission_no,
            'patient' => $this->patientBlock($admission),
            'orgId' => (string) $admission->org_id,
            'orgName' => $admission->org_name,
            'deptId' => $admission->dept_id !== null ? (string) $admission->dept_id : null,
            'deptName' => $admission->dept_name,
            'bedNo' => $admission->bed_no,
            'admittedAt' => $admission->admitted_at !== null ? date('Y-m-d H:i:s', strtotime($admission->admitted_at)) : null,
            'diagnosis' => $admission->diagnosis,
            'severity' => $admission->severity,
            'camera' => $this->cameraBlock($camera),
            'devices' => $devices
                ->map(fn (object $device): array => [
                    'code' => $device->device_code,
                    'name' => $device->name,
                    'type' => $device->device_type,
                    'collectionStatus' => $device->collection_status,
                ])
                ->values()
                ->all(),
            'vitals' => $this->vitalsBlock($admission),
            'version' => (int) $admission->version,
            'updatedAt' => $admission->updated_at !== null ? date('Y-m-d H:i:s', strtotime($admission->updated_at)) : null,
        ];
    }

    /**
     * 住院记录（含机构/科室名称与患者摘要）；join 主数据，缺失时名称为 null。
     */
    private function findAdmission(string $admissionId): ?object
    {
        // 用查询构建器而非模型：别名场景下 SoftDeletes 全局作用域会按基表名拼 where 导致 SQL 错误
        return DB::table('bed_admission as ba')
            ->whereNull('ba.deleted_at')
            ->leftJoin('org_department as od', fn ($join) => $join->on('od.id', '=', 'ba.dept_id')->whereNull('od.deleted_at'))
            ->leftJoin('org_organization as oo', fn ($join) => $join->on('oo.id', '=', 'ba.org_id')->whereNull('oo.deleted_at'))
            ->leftJoin('pat_patient as pp', fn ($join) => $join->on('pp.id', '=', 'ba.patient_id')->whereNull('pp.deleted_at'))
            ->where('ba.id', $admissionId)
            ->selectRaw('ba.*, od.name as dept_name, oo.name as org_name, pp.name as patient_name, pp.gender, pp.age, pp.phone, pp.allergy_history')
            ->first();
    }

    /**
     * 绑定设备的只读列表（含摄像头）。
     *
     * 直接查表而非模型：dev_device 模型与业务归设备接口所有，此处仅读。
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function boundDevices(?int $bedId): \Illuminate\Support\Collection
    {
        if ($bedId === null) {
            return collect();
        }

        return DB::table('dev_device')
            ->where('bed_id', $bedId)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get(['device_code', 'name', 'device_type', 'collection_status', 'stream_url', 'stream_expire_at']);
    }

    /**
     * 患者信息（电话脱敏，只用于展示）。
     *
     * @return array<string, mixed>
     */
    private function patientBlock(object $admission): array
    {
        return [
            'id' => $admission->patient_id !== null ? (string) $admission->patient_id : null,
            'name' => $admission->patient_name,
            'gender' => $admission->gender,
            'age' => $admission->age !== null ? (int) $admission->age : null,
            'phone' => Masker::phone($admission->phone),
            'allergyHistory' => $admission->allergy_history,
        ];
    }

    /**
     * 摄像头块（一床一路；无绑定摄像头返回 null）。
     *
     * playUrl/expireAt 取设备台账的当前短时效地址；online 暂以
     * collection_status=COLLECTING 代理，设备在线判定待设备模块落地后校正。
     *
     * @return array<string, mixed>|null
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

    /**
     * 当前体征（latest_* 快照列）。
     *
     * @return array<string, mixed>
     */
    private function vitalsBlock(object $admission): array
    {
        return [
            'hr' => $admission->latest_hr !== null ? (int) $admission->latest_hr : null,
            'spo2' => $admission->latest_spo2 !== null ? (int) $admission->latest_spo2 : null,
            'rr' => $admission->latest_rr !== null ? (int) $admission->latest_rr : null,
            'temp' => $admission->latest_temp !== null ? (float) $admission->latest_temp : null,
            'nibp' => $admission->latest_nibp,
            'news' => $admission->latest_news_score !== null ? (int) $admission->latest_news_score : null,
            'measuredAt' => $admission->latest_vital_at !== null
                ? date('Y-m-d H:i:s', strtotime($admission->latest_vital_at))
                : null,
        ];
    }
}

<?php

namespace App\Models;

use App\Enums\DeviceCollectionStatus;
use App\Enums\DeviceStatus;
use App\Enums\DeviceType;
use App\Enums\SyncStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 设备镜像（dev_device）。
 *
 * 数据由院内设备管理系统同步而来，本平台只读镜像（接口文档 02 §4.4），
 * 不提供新增 / 编辑 / 删除 / 绑定 / 解绑入口。
 */
class DevDevice extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'dev_device';

 * 床旁设备（dev_device）。
 *
 * 列结构与枚举值镜像真实库 critical_care 的既有 DDL（建表脚本 V0.2）。
 * 注意：本表字段名为 device_code / device_type，接口契约（4.3.8）对外
 * 命名为 code / type，由查询服务做映射，模型层不改名。
 * device_type 无 CHECK 约束（接口文档仅示例 MONITOR / CAMERA），
 * 不写死类型枚举常量，新增类型无需改代码。
 */
class DevDevice extends Model
{
    use SoftDeletes;

    protected $table = 'dev_device';

    /** 已绑定床位 */
    public const STATUS_BOUND = 'BOUND';

    /** 采集中 */
    public const COLLECTION_COLLECTING = 'COLLECTING';

    /** 采集已停止 */
    public const COLLECTION_STOPPED = 'STOPPED';

    /** 采集离线 */
    public const COLLECTION_OFFLINE = 'OFFLINE';

    /** 采集状态未知 */
    public const COLLECTION_UNKNOWN = 'UNKNOWN';

    protected $fillable = [
        'device_code',
        'name',
        'device_type',
        'model',
        'org_id',
        'dept_id',
        'bed_id',
        'patient_id',
        'admission_id',
        'status',
        'collection_status',
        'ext_source',
        'ext_id',
        'synced_at',
        'sync_status',
        'stream_url',
        'stream_expire_at',
    ];

    protected $casts = [
        'device_type' => DeviceType::class,
        'status' => DeviceStatus::class,
        'collection_status' => DeviceCollectionStatus::class,
        'sync_status' => SyncStatus::class,
        'synced_at' => 'datetime',
        'stream_expire_at' => 'datetime',
    ];

    /**
     * 所属机构（orgName 来源）。
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(OrgOrganization::class, 'org_id');
    }

    /**
     * 所属科室（deptName 来源）。
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(OrgDepartment::class, 'dept_id');
    }

    /**
     * 绑定床位（bedNo 来源）。
     */
    public function bed(): BelongsTo
    {
        return $this->belongsTo(BedBed::class, 'bed_id');
    }

    /**
     * 绑定患者（patientName 来源）。
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatPatient::class, 'patient_id');
    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class, 'bed_id');
    }
}

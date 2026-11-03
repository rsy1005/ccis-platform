<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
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
        'synced_at' => 'datetime',
        'stream_expire_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(OrgOrganization::class, 'org_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(OrgDepartment::class, 'dept_id');
    }

    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class, 'bed_id');
    }
}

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
    }
}

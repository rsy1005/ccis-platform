<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 床位（bed_bed）。
 *
 * 列结构与枚举值镜像真实库 DDL（bed_status / bed_type 的 CHECK 约束）。
 * 科室/机构只存 ID，名称经关联 org_department / org_organization 取得；
 * 在床占用以 bed_admission（status=ACTIVE）为准，本表 bed_status 承载
 * 空床/预留/待清洁/维护等床位侧状态。
 */
class Bed extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'bed_bed';

    /** 空床（可用） */
    public const STATUS_AVAILABLE = 'AVAILABLE';

    /** 占用（在床，由 bed_admission 维护） */
    public const STATUS_OCCUPIED = 'OCCUPIED';

    /** 预留 */
    public const STATUS_RESERVED = 'RESERVED';

    /** 待清洁 */
    public const STATUS_CLEANING = 'CLEANING';

    /** 维护中 */
    public const STATUS_MAINTENANCE = 'MAINTENANCE';

    /** 普通床 */
    public const TYPE_GENERAL = 'GENERAL';

    /** ICU 床 */
    public const TYPE_ICU = 'ICU';

    /** 隔离床 */
    public const TYPE_ISOLATION = 'ISOLATION';

    /** 抢救床 */
    public const TYPE_EMERGENCY = 'EMERGENCY';

    /** 观察床 */
    public const TYPE_OBSERVATION = 'OBSERVATION';

    protected $fillable = [
        'bed_no',
        'hip_bed_code',
        'org_id',
        'dept_id',
        'hip_dept_id',
        'area_id',
        'area_name',
        'room_no',
        'bed_property',
        'bed_type_id',
        'bed_type_name',
        'bed_region_id',
        'bed_region_name',
        'is_effective',
        'bed_type',
        'bed_status',
        'reserved_patient_id',
        'reserve_reason',
        'reserved_by',
        'reserved_at',
        'reserved_until',
        'sort_no',
    ];

    protected $casts = [
        'is_effective' => 'boolean',
        // camera_online 不是本表列，是列表查询里 dev_device EXISTS 子查询的计算别名
        'camera_online' => 'boolean',
        'reserved_at' => 'datetime',
        'reserved_until' => 'datetime',
    ];

    public function admissions(): HasMany
    {
        return $this->hasMany(BedAdmission::class, 'bed_id');
    }

    /** 在院（ACTIVE）的入院记录 */
    public function activeAdmissions(): HasMany
    {
        return $this->admissions()->where('status', BedAdmission::STATUS_ACTIVE);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(OrgOrganization::class, 'org_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(OrgDepartment::class, 'dept_id');
    }

    /** 有效床位范围（统计与列表的公共口径） */
    public function scopeEffective(Builder $query): Builder
    {
        return $query->where('is_effective', 1);
    }
}

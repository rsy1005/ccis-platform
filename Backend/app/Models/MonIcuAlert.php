<?php

namespace App\Models;

use App\Enums\IcuAlertStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ICU 预警筛查（mon_icu_alert）。
 *
 * 列表展示的预警项目/评分/状态来自本表；患者/机构/科室/床号经关联补名。
 * 本表无软删字段，直接物理查询；ext_source/ext_id 用于外部同步幂等，不参与展示。
 */
class MonIcuAlert extends Model
{
    use HasFactory;

    protected $table = 'mon_icu_alert';

    protected $fillable = [
        'patient_id',
        'admission_id',
        'org_id',
        'dept_id',
        'alert_item',
        'score',
        'status',
        'description',
        'occurred_at',
        'handled_at',
        'handled_by',
        'ext_source',
        'ext_id',
        'synced_at',
    ];

    protected $casts = [
        'status' => IcuAlertStatus::class,
        'score' => 'float',
        'occurred_at' => 'datetime',
        'handled_at' => 'datetime',
        'synced_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatPatient::class, 'patient_id');
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(BedAdmission::class, 'admission_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(OrgOrganization::class, 'org_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(OrgDepartment::class, 'dept_id');
    }
}
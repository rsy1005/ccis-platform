<?php

namespace App\Models;

use App\Enums\WarningCategory;
use App\Enums\WarningSeverity;
use App\Enums\WarningStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 预警台账（wrn_warning）。
 *
 * 状态流转由 WarningActionService 负责；本模型只做表映射与关联。
 */
class WrnWarning extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'wrn_warning';

    protected $fillable = [
        'warning_no',
        'severity',
        'category',
        'warning_name',
        'patient_id',
        'admission_id',
        'event_id',
        'org_id',
        'dept_id',
        'bed_no',
        'healthcare_record_no',
        'trigger_metric',
        'trigger_value',
        'threshold',
        'status',
        'handler_id',
        'handler_name',
        'description',
        'triggered_at',
        'handled_at',
        'source',
        'version',
    ];

    protected $casts = [
        'severity' => WarningSeverity::class,
        'category' => WarningCategory::class,
        'status' => WarningStatus::class,
        'triggered_at' => 'datetime',
        'handled_at' => 'datetime',
        'abnormal_status' => 'integer',
        'version' => 'integer',
    ];

    /**
     * 患者（姓名/性别/年龄来源）。
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatPatient::class, 'patient_id');
    }

    /**
     * 机构（orgName 来源）。
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(OrgOrganization::class, 'org_id');
    }

    /**
     * 科室（deptName 来源）。
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(OrgDepartment::class, 'dept_id');
    }

    /**
     * 在院记录。
     */
    public function admission(): BelongsTo
    {
        return $this->belongsTo(BedAdmission::class, 'admission_id');
    }
}

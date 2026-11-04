<?php

namespace App\Models;

use App\Enums\InterventionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 干预记录（mon_intervention）。
 *
 * 待预测与干预记录列表：预测结论/干预措施/状态与时间来自本表，
 * 患者/机构/科室经关联补名。复评/归档等状态动作由后续接口实现。
 */
class MonIntervention extends Model
{
    use HasFactory;

    protected $table = 'mon_intervention';

    protected $fillable = [
        'patient_id',
        'admission_id',
        'org_id',
        'dept_id',
        'prediction',
        'measure',
        'status',
        'doctor_id',
        'predicted_at',
        'reviewed_at',
        'reviewed_by',
        'archived_at',
        'version',
    ];

    protected $casts = [
        'status' => InterventionStatus::class,
        'predicted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'archived_at' => 'datetime',
        'version' => 'integer',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatPatient::class, 'patient_id');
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
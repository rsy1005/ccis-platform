<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 急救事件（ems_event）。
 *
 * 事件是调度主链路的核心：接警建档生成事件号，状态只通过动作接口推进。
 */
class EmsEvent extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ems_event';

    protected $fillable = [
        'event_no',
        'status',
        'risk_level',
        'triage_level',
        'chief_complaint',
        'provisional_diagnosis',
        'address',
        'longitude',
        'latitude',
        'call_time',
        'occurred_at',
        'target_org_id',
        'target_dept_id',
        'patient_id',
        'hip_patient_id',
        'hip_encounter_id',
        'healthcare_record_no',
        'treatment_plan_id',
        'source',
        'ext_task_no',
        'synced_at',
        'sync_status',
        'expected_arrival_at',
        'scene_note',
        'hospital_arrived_at',
        'closed_at',
        'version',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'call_time' => 'datetime',
        'occurred_at' => 'datetime',
        'synced_at' => 'datetime',
        'expected_arrival_at' => 'datetime',
        'hospital_arrived_at' => 'datetime',
        'closed_at' => 'datetime',
        'deleted_at' => 'datetime',
        'longitude' => 'float',
        'latitude' => 'float',
        'patient_id' => 'integer',
        'target_org_id' => 'integer',
        'target_dept_id' => 'integer',
        'version' => 'integer',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatPatient::class, 'patient_id', 'id');
    }

    public function targetOrg(): BelongsTo
    {
        return $this->belongsTo(OrgOrganization::class, 'target_org_id', 'id');
    }

    public function treatmentPlan(): BelongsTo
    {
        return $this->belongsTo(EmsTreatmentPlan::class, 'treatment_plan_id', 'id');
    }

    public function dispatchTasks(): HasMany
    {
        return $this->hasMany(EmsDispatchTask::class, 'event_id', 'id');
    }

    /**
     * 最新调度任务：事件详情与大屏只认最新一条，避免被历史改派任务干扰。
     */
    public function latestDispatchTask(): HasOne
    {
        return $this->hasOne(EmsDispatchTask::class, 'event_id', 'id')->latestOfMany('id');
    }
}

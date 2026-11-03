<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 会诊单（cst_consultation）。
 *
 * 房间字段（rtc_session_id / room_id / rtc_url / media_mode / rtc_status /
 * room_status 等）唯一写入方是会诊室，主系统只读；
 * 唯一例外：建房调用失败时主系统置 media_mode=PLACEHOLDER、rtc_sync_status=2。
 */
class CstConsultation extends Model
{
    use ApiSerializes;
    use SoftDeletes;

    protected $table = 'cst_consultation';

    protected $fillable = [
        'consult_no',
        'title',
        'status',
        'source',
        'biz_category',
        'patient_id',
        'event_id',
        'vehicle_id',
        'applicant_id',
        'applicant_org_id',
        'applicant_dept_id',
        'target_org_id',
        'target_dept_id',
        'target_doctor_id',
        'accepted_doctor_id',
        'accepted_dept_id',
        'accepted_at',
        'queue_id',
        'assignment_status',
        'assignee_id',
        'assigned_at',
        'sla_deadline',
        'sla_status',
        'media_mode',
        'rtc_sync_status',
        'conclusion',
        'conclusion_at',
        'remark',
        'version',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'accepted_at' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'room_created_at' => 'datetime',
        'room_closed_at' => 'datetime',
        'assigned_at' => 'datetime',
        'sla_deadline' => 'datetime',
        'conclusion_at' => 'datetime',
        'ext_response' => 'array',
        'version' => 'integer',
        'rtc_sync_status' => 'integer',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatPatient::class, 'patient_id');
    }

    public function applicantOrg(): BelongsTo
    {
        return $this->belongsTo(OrgOrganization::class, 'applicant_org_id');
    }

    public function applicantDept(): BelongsTo
    {
        return $this->belongsTo(OrgDepartment::class, 'applicant_dept_id');
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_id');
    }

    public function targetOrg(): BelongsTo
    {
        return $this->belongsTo(OrgOrganization::class, 'target_org_id');
    }

    public function targetDept(): BelongsTo
    {
        return $this->belongsTo(OrgDepartment::class, 'target_dept_id');
    }

    public function dutyQueue(): BelongsTo
    {
        return $this->belongsTo(SysDutyQueue::class, 'queue_id');
    }

    public function targetDoctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_doctor_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * 未结束的会诊（同车同事件幂等键的作用域）。
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['FINISHED', 'CANCELLED']);
    }
}

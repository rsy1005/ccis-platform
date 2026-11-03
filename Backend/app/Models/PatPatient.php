<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 患者主档（pat_patient）。
 *
 * 主系统可写字段仅限调度患者登记（接口文档 4.2.6）；
 * 临床摘要（病历/体征/NEWS）只读，不提供编辑入口。
 */
class PatPatient extends Model
{
    use ApiSerializes;
    use SoftDeletes;

    protected $table = 'pat_patient';

    protected $fillable = [
        'patient_no',
        'hip_profile_id',
        'hip_patient_id',
        'medical_record_no',
        'name',
        'patient_type',
        'gender',
        'gender_code',
        'marital_status_code',
        'living_status',
        'platform_status',
        'birth_date',
        'age',
        'age_unit',
        'id_card_no',
        'id_card_last4',
        'phone',
        'address',
        'contact_name',
        'contact_phone',
        'allergy_history',
        'source',
        'source_system',
        'source_id',
        'org_id',
        'dept_id',
        'stage',
        'focus',
        'first_visit_at',
        'remark',
        'version',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'first_visit_at' => 'datetime',
        'hip_synced_at' => 'datetime',
        'deleted_at' => 'datetime',
        'age' => 'integer',
        'org_id' => 'integer',
        'dept_id' => 'integer',
        'version' => 'integer',
    ];
}

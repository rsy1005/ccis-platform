<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 患者主档（pat_patient）。
 *
 * 本模块只允许「调度患者登记」写主档基础信息，
 * 不写症状、病史、体征与 NEWS。
 */
class PatPatient extends Model
{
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

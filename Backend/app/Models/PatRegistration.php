<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 登记单（pat_registration）。
 *
 * 调度患者登记时同步生成一条现场登记单（channel=SCENE）。
 */
class PatRegistration extends Model
{
    use SoftDeletes;

    protected $table = 'pat_registration';

    protected $fillable = [
        'registration_no',
        'patient_id',
        'hip_patient_id',
        'healthcare_record_id',
        'healthcare_record_no',
        'healthcare_type',
        'healthcare_record_status',
        'event_id',
        'channel',
        'status',
        'check_status',
        'checked_at',
        'receiver_org_id',
        'receiver_dept_id',
        'receiver_doctor_id',
        'supplement',
        'note',
        'submitted_at',
        'confirmed_at',
        'ext_source',
        'ext_id',
        'version',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
        'submitted_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'deleted_at' => 'datetime',
        'patient_id' => 'integer',
        'event_id' => 'integer',
        'version' => 'integer',
    ];
}

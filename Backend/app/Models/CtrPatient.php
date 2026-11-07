<?php

namespace App\Models;

/**
 * 中心在管患者（ctr_patient）。
 *
 * patient_id 指向 pat_patient，admission_id 指向 bed_admission（可空）；
 * status 由数据库 CHECK 约束限定 ACTIVE / LEFT，
 * 「在管」口径 = status='ACTIVE' 且 left_at IS NULL；无软删除。
 */
class CtrPatient extends Model
{
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_LEFT = 'LEFT';

    protected $table = 'ctr_patient';

    protected $fillable = [
        'center_id',
        'patient_id',
        'admission_id',
        'stage',
        'bed_no',
        'duty_doctor_id',
        'joined_at',
        'left_at',
        'status',
    ];

    protected $casts = [
        'center_id' => 'integer',
        'patient_id' => 'integer',
        'admission_id' => 'integer',
        'duty_doctor_id' => 'integer',
        'joined_at' => 'datetime',
        'left_at' => 'datetime',
    ];
}
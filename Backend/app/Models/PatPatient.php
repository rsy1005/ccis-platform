<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 患者（pat_patient）。
 *
 * 当前仅作为设备的关联展示数据（patientName）使用，字段按需补充。
 */
class PatPatient extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pat_patient';

    protected $fillable = [
        'patient_no',
        'medical_record_no',
        'name',
        'gender',
        'age',
        'birth_date',
        'phone',
        'org_id',
        'dept_id',
        'source',
        'focus',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'focus' => 'boolean',
        'first_visit_at' => 'datetime',
    ];
}

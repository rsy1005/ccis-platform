<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 在院占用（bed_admission）。
 */
class BedAdmission extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'bed_admission';

    protected $fillable = [
        'admission_no',
        'patient_id',
        'org_id',
        'dept_id',
        'bed_id',
        'bed_no',
        'healthcare_record_no',
        'admission_type',
        'status',
        'admitted_at',
        'discharged_at',
        'diagnosis',
        'severity',
    ];

    protected $casts = [
        'admitted_at' => 'datetime',
        'discharged_at' => 'datetime',
        'version' => 'integer',
    ];
}

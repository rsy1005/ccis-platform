<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 急救事件（ems_event）。重点关注患者的主诉来源。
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
        'occurred_at',
        'target_org_id',
        'target_dept_id',
        'patient_id',
        'healthcare_record_no',
        'source',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'version' => 'integer',
    ];
}

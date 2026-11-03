<?php

namespace App\Models;

/**
 * 病历记录（clin_record）。
 *
 * 外部来源的临床记录恒为只读（read_only=true），
 * 本模块只在 120 推送病例查询中读取。
 */
class ClinRecord extends Model
{
    protected $table = 'clin_record';

    protected $fillable = [
        'record_no',
        'scope',
        'record_type',
        'patient_id',
        'event_id',
        'admission_id',
        'form_progress',
        'submit_status',
        'chief_complaint',
        'present_illness',
        'past_history',
        'physical_exam',
        'diagnosis',
        'treatment',
        'occurred_at',
        'content',
        'operator_name',
        'unit',
        'review_status',
        'source_system',
        'source_id',
        'synced_at',
        'read_only',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'synced_at' => 'datetime',
        'read_only' => 'boolean',
        'patient_id' => 'integer',
        'event_id' => 'integer',
    ];
}

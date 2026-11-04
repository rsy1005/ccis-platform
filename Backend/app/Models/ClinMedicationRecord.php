<?php

namespace App\Models;

/**
 * 用药记录（clin_medication_record）。
 *
 * EMR/HIS 只读镜像，本系统不提供新增/修改入口。
 */
class ClinMedicationRecord extends Model
{
    protected $table = 'clin_medication_record';

    protected $fillable = [
        'record_no',
        'patient_id',
        'event_id',
        'admission_id',
        'healthcare_record_no',
        'drug_code',
        'drug_name',
        'dosage',
        'unit',
        'route',
        'frequency',
        'executed_at',
        'executor_id',
        'executor_name',
        'exec_status',
        'source_system',
        'source_id',
        'synced_at',
        'read_only',
    ];

    protected $casts = [
        'executed_at' => 'datetime',
        'synced_at' => 'datetime',
        'read_only' => 'boolean',
        'patient_id' => 'integer',
        'event_id' => 'integer',
        'admission_id' => 'integer',
        'executor_id' => 'integer',
    ];
}

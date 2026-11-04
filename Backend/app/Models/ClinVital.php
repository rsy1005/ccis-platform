<?php

namespace App\Models;

/**
 * 体征记录（clin_vital）。
 *
 * 数据由监护设备/急救车/HIS 经内部接口批量写入，本模块只读。
 */
class ClinVital extends Model
{
    protected $table = 'clin_vital';

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'patient_id',
        'admission_id',
        'record_id',
        'event_id',
        'measured_at',
        'hr',
        'rr',
        'spo2',
        'temp',
        'sbp',
        'dbp',
        'consciousness',
        'oxygen_therapy',
        'source',
        'source_system',
        'source_id',
        'created_at',
    ];

    protected $casts = [
        'measured_at' => 'datetime',
        'created_at' => 'datetime',
        'patient_id' => 'integer',
        'admission_id' => 'integer',
        'record_id' => 'integer',
        'event_id' => 'integer',
        'oxygen_therapy' => 'boolean',
    ];
}

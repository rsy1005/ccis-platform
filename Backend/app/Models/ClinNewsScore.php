<?php

namespace App\Models;

/**
 * NEWS 评分（clin_news_score）。
 *
 * 只读系统计算结果：接口不读人工提交值，也不在本模块写评分。
 */
class ClinNewsScore extends Model
{
    protected $table = 'clin_news_score';

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'patient_id',
        'admission_id',
        'vital_id',
        'event_id',
        'total_score',
        'risk_level',
        'rule_version',
        'insufficient_data',
        'source',
        'calculated_at',
        'created_at',
    ];

    protected $casts = [
        'total_score' => 'integer',
        'insufficient_data' => 'boolean',
        'calculated_at' => 'datetime',
        'created_at' => 'datetime',
        'patient_id' => 'integer',
        'event_id' => 'integer',
    ];
}

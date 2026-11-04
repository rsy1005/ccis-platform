<?php

namespace App\Models;

/**
 * 证件 OCR 识别留痕（pat_ocr_record）。
 *
 * 识别结果只供表单回填，不直接覆盖患者主档；
 * 证件照属敏感件，页面只显示缩略与脱敏信息。
 */
class PatOcrRecord extends Model
{
    protected $table = 'pat_ocr_record';

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'patient_id',
        'ocr_type',
        'image_url',
        'image_file_id',
        'ocr_result',
        'confidence',
        'operator_id',
        'created_at',
    ];

    protected $casts = [
        'ocr_result' => 'array',
        'created_at' => 'datetime',
        'patient_id' => 'integer',
        'operator_id' => 'integer',
    ];
}

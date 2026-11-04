<?php

namespace App\Models;

/**
 * 病历四组多选（clin_record_four_group）。
 *
 * 院前病历表单的症状/病史/检查/处置四组多选项，随病历只读返回。
 */
class ClinRecordFourGroup extends Model
{
    protected $table = 'clin_record_four_group';

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'record_id',
        'group_code',
        'group_name',
        'option_code',
        'option_name',
        'sort_no',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'record_id' => 'integer',
        'sort_no' => 'integer',
    ];
}

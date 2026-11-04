<?php

namespace App\Models;

/**
 * NEWS 评分单项（clin_news_score_item）。
 *
 * 每项一行；inputsSnapshot 由 items 还原返回，不单独落 JSONB。
 */
class ClinNewsScoreItem extends Model
{
    protected $table = 'clin_news_score_item';

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'score_id',
        'item_code',
        'item_name',
        'value',
        'score',
        'sort_no',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'score_id' => 'integer',
        'score' => 'integer',
        'sort_no' => 'integer',
    ];
}

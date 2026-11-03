<?php

namespace App\Models;

/**
 * 转运交接确认项（trf_handover_item）。
 *
 * 身份关联 affectedRecords 统计会用到，暂无独立业务入口。
 */
class TrfHandoverItem extends Model
{
    protected $table = 'trf_handover_item';

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'transfer_id',
        'item_code',
        'item_name',
        'checked',
        'remark',
        'sort_no',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'transfer_id' => 'integer',
        'checked' => 'boolean',
        'sort_no' => 'integer',
    ];
}

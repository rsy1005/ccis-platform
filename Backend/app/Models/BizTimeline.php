<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * 通用业务时间线（biz_timeline）。
 *
 * 只追加不修改：表内没有 updated_at，也不提供更新入口。
 */
class BizTimeline extends Model
{
    use HasFactory;

    protected $table = 'biz_timeline';

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'owner_type',
        'owner_id',
        'patient_id',
        'org_id',
        'org_name',
        'action',
        'from_status',
        'to_status',
        'content',
        'operator_id',
        'operator_name',
        'occurred_at',
        'created_at',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'created_at' => 'datetime',
        'owner_id' => 'integer',
        'patient_id' => 'integer',
        'org_id' => 'integer',
        'operator_id' => 'integer',
    ];
}

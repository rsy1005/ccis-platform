<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * 通用业务时间线（biz_timeline）。
 *
 * 只追加不修改；owner_type=WARNING 时 owner_id 为 wrn_warning.id。
 */
class BizTimeline extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'biz_timeline';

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
    ];
}

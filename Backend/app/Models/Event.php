<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 急救事件（ems_event）。
 *
 * 车辆监控只读关联事件摘要（事件号/状态/风险等级/主诉），
 * 事件完整字段与状态流转由急救调度模块落地。
 */
class Event extends Model
{
    use SoftDeletes;

    protected $table = 'ems_event';

    protected $fillable = [
        'event_no',
        'status',
        'risk_level',
        'chief_complaint',
    ];
}

<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Model;

/**
 * 会诊转交记录（cst_consultation_handover，差异清单 11）。
 *
 * 只增不改：纠正错转需新增一条记录；同一会诊同时只允许一条 PENDING。
 */
class CstConsultationHandover extends Model
{
    use ApiSerializes;

    public $timestamps = false;

    protected $table = 'cst_consultation_handover';

    protected $fillable = [
        'consultation_id',
        'from_doctor_id',
        'to_doctor_id',
        'to_queue_id',
        'reason',
        'status',
        'reject_reason',
        'created_by',
        'created_at',
        'handled_by',
        'handled_at',
        'expires_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'handled_at' => 'datetime',
        'expires_at' => 'datetime',
    ];
}

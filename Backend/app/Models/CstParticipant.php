<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 会诊参与人（cst_participant）。
 *
 * 入离会时间与在线态由会诊室直写（source=EXTERNAL 行），主系统只读；
 * 主系统只在手工补录时写 role=3 的 LOCAL 行，两边按
 * (consultation_id, user_id, role=3) upsert，互不覆盖 source。
 * 表内没有 updated_at，只有 created_at 与 soft delete 的 deleted_at。
 */
class CstParticipant extends Model
{
    use ApiSerializes;
    use SoftDeletes;

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $table = 'cst_participant';

    protected $fillable = [
        'consultation_id',
        'user_id',
        'role',
        'role_name',
        'name',
        'org_name',
        'join_at',
        'leave_at',
        'source',
        'online',
        'phone',
        'invite_url',
        'sms_no',
        'sms_status',
        'sms_error',
        'sms_sent_at',
    ];

    protected $casts = [
        'consultation_id' => 'integer',
        'user_id' => 'integer',
        'role' => 'integer',
        'join_at' => 'datetime',
        'leave_at' => 'datetime',
        'online' => 'boolean',
        'sms_sent_at' => 'datetime',
    ];

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(CstConsultation::class, 'consultation_id');
    }
}

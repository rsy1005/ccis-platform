<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 会诊协调请求（cst_consultation_coordination）。
 *
 * 只留痕与提醒，不改变会诊的承接状态与会诊状态。
 */
class CstConsultationCoordination extends Model
{
    use ApiSerializes;

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $table = 'cst_consultation_coordination';

    protected $fillable = [
        'consultation_id',
        'reason',
        'channel',
        'notified_count',
        'notified_user_ids',
        'status',
        'created_by',
        'created_at',
    ];

    protected $casts = [
        'notified_count' => 'integer',
        'notified_user_ids' => 'array',
        'created_at' => 'datetime',
    ];

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(CstConsultation::class, 'consultation_id');
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 会诊过程意见（cst_opinion）。
 *
 * 只追加不修改：表内没有 updated_at，也不提供更新入口。
 * 外部会诊室不写主系统意见，只有主系统接口写入。
 */
class CstOpinion extends Model
{
    use ApiSerializes;

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $table = 'cst_opinion';

    protected $fillable = [
        'consultation_id',
        'content',
        'voice_url',
        'recorder_id',
        'recorder_name',
        'recorded_at',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'recorder_id' => 'integer',
    ];

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(CstConsultation::class, 'consultation_id');
    }
}

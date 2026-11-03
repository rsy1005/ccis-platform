<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 床位危重事件告警（bed_alert）。
 *
 * 镜像真实库 critical_care 的既有 DDL：只有 created_at、无 updated_at，
 * 也不做软删（无 deleted_at）。level / status 取值见真实库 CHECK 约束，
 * 业务口径仅开放下方四个状态（CHECK 中另含 ACCEPTED 等急救流程历史遗留值，
 * 见代码修改记录 2026-11-02，参数校验不放开）。
 */
class BedAlert extends Model
{
    protected $table = 'bed_alert';

    const CREATED_AT = 'created_at';

    const UPDATED_AT = null;

    /** 危重 */
    public const LEVEL_CRITICAL = 'CRITICAL';

    /** 严重 */
    public const LEVEL_MAJOR = 'MAJOR';

    /** 一般 */
    public const LEVEL_MINOR = 'MINOR';

    /** 待处置 */
    public const STATUS_PENDING = 'PENDING';

    /** 处置中 */
    public const STATUS_PROCESSING = 'PROCESSING';

    /** 已处置 */
    public const STATUS_HANDLED = 'HANDLED';

    /** 已忽略 */
    public const STATUS_IGNORED = 'IGNORED';

    protected $fillable = [
        'admission_id',
        'bed_id',
        'patient_id',
        'org_id',
        'dept_id',
        'alert_type',
        'level',
        'trigger_value',
        'status',
        'description',
        'handled_by',
        'handled_at',
        'triggered_at',
    ];

    protected $casts = [
        'handled_at' => 'datetime',
        'triggered_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatPatient::class, 'patient_id');
    }

    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class, 'bed_id');
    }
}

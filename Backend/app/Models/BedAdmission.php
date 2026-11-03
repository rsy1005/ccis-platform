<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 在院占用（bed_admission）。
 */
class BedAdmission extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'bed_admission';

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 床位入院记录（bed_admission）。
 *
 * 在床占用的唯一事实来源：一条 ACTIVE 记录代表该床位当前被占用
 * （部分唯一索引 uk_bed_admission_active_bed 由数据库强制每床至多一条）。
 * latest_* 列为体征快照（详情页 vitals 块的展示口径），明细在 clin_vital。
 */
class BedAdmission extends Model
{
    use SoftDeletes;

    protected $table = 'bed_admission';

    /** 在院（占用床位） */
    public const STATUS_ACTIVE = 'ACTIVE';

    /** 已出床 */
    public const STATUS_DISCHARGED = 'DISCHARGED';

    /** 转科/转院 */
    public const STATUS_TRANSFERRED = 'TRANSFERRED';

    /** 危重 */
    public const SEVERITY_CRITICAL = 'CRITICAL';

    /** 关注 */
    public const SEVERITY_ATTENTION = 'ATTENTION';

    /** 平稳 */
    public const SEVERITY_STABLE = 'STABLE';

    protected $fillable = [
        'admission_no',
        'patient_id',
        'org_id',
        'dept_id',
        'bed_id',
        'bed_no',
        'hip_encounter_id',
        'healthcare_record_id',
        'healthcare_record_no',
        'admission_type',
        'status',
        'admitted_at',
        'discharged_at',
        'diagnosis',
        'severity',
        'attending_doctor_id',
        'duty_doctor_id',
        'allergy_history',
        'latest_news_score',
        'latest_vital_at',
        'latest_hr',
        'latest_rr',
        'latest_spo2',
        'latest_temp',
        'latest_nibp',
        'source_system',
        'source_id',
        'synced_at',
        'version',
    ];

    protected $casts = [
        'admitted_at' => 'datetime',
        'discharged_at' => 'datetime',
        'version' => 'integer',
    ];
        'latest_vital_at' => 'datetime',
        'synced_at' => 'datetime',
    ];

    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class, 'bed_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatPatient::class, 'patient_id');
    }
}

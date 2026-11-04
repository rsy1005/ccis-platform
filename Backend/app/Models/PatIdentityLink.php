<?php

namespace App\Models;

/**
 * 临时身份与正式档案关联记录（pat_identity_link）。
 *
 * 只追加不改写：更正 = 原记录置 CORRECTED + 新建 ACTIVE 记录；
 * 同一临时患者同时只允许一条 ACTIVE（部分唯一索引保证）。
 */
class PatIdentityLink extends Model
{
    protected $table = 'pat_identity_link';

    /** 生效中 */
    public const STATUS_ACTIVE = 'ACTIVE';

    /** 已更正 */
    public const STATUS_CORRECTED = 'CORRECTED';

    /** 已撤销 */
    public const STATUS_REVOKED = 'REVOKED';

    /** 被新关联替代 */
    public const STATUS_SUPERSEDED = 'SUPERSEDED';

    protected $fillable = [
        'direction',
        'temp_patient_id',
        'temp_no',
        'temp_name',
        'formal_patient_id',
        'formal_patient_no',
        'formal_name',
        'hip_patient_id',
        'medical_record_no',
        'healthcare_record_no',
        'status',
        'confirm_note',
        'reason',
        'corrected_at',
        'linked_at',
        'linked_by',
        'linked_by_name',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'corrected_at' => 'datetime',
        'linked_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'temp_patient_id' => 'integer',
        'formal_patient_id' => 'integer',
        'linked_by' => 'integer',
    ];
}

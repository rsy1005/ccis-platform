<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 患者主档（pat_patient）。
 *
 * 主系统可写字段仅限调度患者登记（接口文档 4.2.6）；
 * 临床摘要（病历/体征/NEWS）只读，不提供编辑入口。
 * 床位列表/详情的患者摘要（name/gender/age）来自本表；
 * 诊断与严重程度在 bed_admission 上（入院时固化）。
 */
class PatPatient extends Model
{
    use ApiSerializes, HasFactory;
    use SoftDeletes;

    protected $table = 'pat_patient';

    /** 男 */
    public const GENDER_MALE = 'MALE';

    /** 女 */
    public const GENDER_FEMALE = 'FEMALE';

    protected $fillable = [
        'patient_no',
        'temp_no',
        'hip_profile_id',
        'hip_patient_id',
        'medical_record_no',
        'name',
        'patient_type',
        'identity_status',
        'linked_patient_id',
        'gender',
        'gender_code',
        'marital_status_code',
        'living_status',
        'platform_status',
        'birth_date',
        'age',
        'age_unit',
        'id_card_no',
        'id_card_last4',
        'phone',
        'id_card_no',
        'address',
        'contact_name',
        'contact_phone',
        'allergy_history',
        'source',
        'source_system',
        'source_id',
        'org_id',
        'dept_id',
        'stage',
        'focus',
        'first_visit_at',
        'remark',
        'version',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'first_visit_at' => 'datetime',
        'hip_synced_at' => 'datetime',
        'deleted_at' => 'datetime',
        'age' => 'integer',
        'org_id' => 'integer',
        'dept_id' => 'integer',
        'linked_patient_id' => 'integer',
        'version' => 'integer',
        'focus' => 'boolean',
    ];
}

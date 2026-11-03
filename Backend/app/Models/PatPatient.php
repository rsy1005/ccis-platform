<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 患者主档（pat_patient）。
 *
 * 主系统可写字段仅限调度患者登记（接口文档 4.2.6）；
 * 临床摘要（病历/体征/NEWS）只读，不提供编辑入口。
 */
class PatPatient extends Model
{
    use ApiSerializes;
    use SoftDeletes;

    protected $table = 'pat_patient';

    protected $fillable = [
        'patient_no',
        'temp_no',
        'name',
        'patient_type',
        'identity_status',
        'linked_patient_id',
        'gender',
        'age',
        'age_unit',
        'phone',
        'id_card_no',
        'address',
        'source',
        'org_id',
        'dept_id',
        'stage',
        'remark',
        'version',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'age' => 'integer',
        'birth_date' => 'date',
        'version' => 'integer',
    ];
}

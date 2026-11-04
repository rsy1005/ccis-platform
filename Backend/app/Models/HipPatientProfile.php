<?php

namespace App\Models;

/**
 * 平台患者主档镜像（hip_patient_profile）。
 *
 * 互认平台 API-04 同步落地的只读镜像；
 * 身份关联候选查询（4.4.18）以此为准，不实时调平台。
 */
class HipPatientProfile extends Model
{
    protected $table = 'hip_patient_profile';

    protected $fillable = [
        'org_id',
        'org_name',
        'patient_id',
        'medical_record_no',
        'register_time',
        'registrant_id',
        'registrant',
        'status',
        'feature_param',
        'remark',
        'name',
        'name_pinyin',
        'gender_code',
        'gender_name',
        'birth_date',
        'age',
        'id_card_no',
        'telecom',
        'living_status',
        'data_version',
        'resident_master_index',
        'resident_medical_card_infos',
        'raw_payload',
        'synced_at',
    ];

    protected $casts = [
        'register_time' => 'datetime',
        'birth_date' => 'datetime',
        'synced_at' => 'datetime',
        'feature_param' => 'array',
        'resident_master_index' => 'array',
        'resident_medical_card_infos' => 'array',
        'raw_payload' => 'array',
        'org_id' => 'integer',
        'status' => 'integer',
    ];
}

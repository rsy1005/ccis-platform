<?php

namespace App\Models;

/**
 * 平台就诊记录镜像（hip_encounter）。
 *
 * 互认平台 API-05 同步落地的只读镜像；
 * 身份关联候选查询（4.4.18）返回 currentEncounter 时读取。
 */
class HipEncounter extends Model
{
    protected $table = 'hip_encounter';

    protected $fillable = [
        'org_id',
        'healthcare_record_id',
        'healthcare_record_no',
        'patient_id',
        'patient_name',
        'pinyin',
        'nation',
        'id_card_no',
        'healthcare_record_times',
        'hospitalization_number',
        'medical_card_id',
        'medical_card_type',
        'medical_card_type_name',
        'medical_card_no',
        'medical_record_no',
        'gender',
        'gender_code',
        'age',
        'address',
        'birthday',
        'phone',
        'area_id',
        'area_name',
        'room_id',
        'room_number',
        'bed_id',
        'bed_number',
        'nursing_level',
        'encounter_time',
        'start_time',
        'pre_out_hospital_date',
        'out_hospital_settle_date',
        'diagnosis_code',
        'diagnosis_name',
        'main_diagnosis_code',
        'main_diagnosis_name',
        'healthcare_record_status',
        'healthcare_type',
        'dept_id',
        'dept_name',
        'doctor_id',
        'doctor_name',
        'healthcare_period_id',
        'last_encounter_time',
        'chief_nurse_id',
        'chief_nurse_name',
        'cost_category_code',
        'cost_category_name',
        'cost_nature_code',
        'cost_nature_name',
        'education_code',
        'education',
        'neonatal',
        'marriage_code',
        'marriage',
        'occupation_type',
        'occupation_type_code',
        'further_consultation_status',
        'native_place',
        'diagnosis_list',
        'resident_contact_infos',
        'medical_record_data_list',
        'raw_payload',
        'synced_at',
    ];

    protected $casts = [
        'encounter_time' => 'datetime',
        'start_time' => 'datetime',
        'birthday' => 'datetime',
        'synced_at' => 'datetime',
        'diagnosis_list' => 'array',
        'resident_contact_infos' => 'array',
        'medical_record_data_list' => 'array',
        'raw_payload' => 'array',
        'org_id' => 'integer',
        'healthcare_record_id' => 'integer',
        'neonatal' => 'boolean',
    ];
}

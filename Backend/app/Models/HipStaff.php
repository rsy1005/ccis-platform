<?php

namespace App\Models;

/**
 * 医院信息平台职工目录镜像（只允许同步任务写入）。
 *
 * 字段口径见 public.sql `hip_staff`；staff_id 为 bigint，
 * 模拟器字符串工号（S0001）需待表结构调整，业务关联以 job_number 为准。
 */
class HipStaff extends Model
{
    protected $table = 'hip_staff';

    protected $fillable = [
        'org_id',
        'staff_id',
        'job_number',
        'account_no',
        'name',
        'pinyin',
        'pinyin_initials',
        'wbm',
        'gender_code',
        'gender_name',
        'telephone',
        'birth_day',
        'marital_status_code',
        'marital_status_name',
        'nation_code',
        'nation_name',
        'photo',
        'sign',
        'introduction',
        'status',
        'personnel_dept_id',
        'personnel_dept_name',
        'business_dept_id',
        'business_dept_name',
        'personnel_depts',
        'business_depts',
        'qualifications',
        'raw_payload',
        'synced_at',
    ];

    protected $casts = [
        'org_id' => 'integer',
        'staff_id' => 'integer',
        'birth_day' => 'date',
        'status' => 'integer',
        'personnel_dept_id' => 'integer',
        'business_dept_id' => 'integer',
        'personnel_depts' => 'array',
        'business_depts' => 'array',
        'qualifications' => 'array',
        'raw_payload' => 'array',
        'synced_at' => 'datetime',
    ];
}

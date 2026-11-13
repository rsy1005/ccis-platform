<?php

namespace App\Models;

/**
 * 专家管理操作日志（expert_operation_log）。
 *
 * public.sql 未预置该表，由迁移创建；只写不改，expert_name 冗余存储便于专家删除后追溯。
 */
class ExpertOperationLog extends Model
{
    public $timestamps = false;

    protected $table = 'expert_operation_log';

    protected $fillable = [
        'expert_id',
        'expert_name',
        'action',
        'detail',
        'operator',
        'operator_id',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];
}

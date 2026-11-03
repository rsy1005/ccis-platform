<?php

namespace App\Models;

/**
 * 共享人员快照（biz_crew_member）。
 *
 * owner_type=DISPATCH_TASK / AMBULANCE_SHIFT，外部人员 user_id 可为空。
 */
class BizCrewMember extends Model
{
    protected $table = 'biz_crew_member';

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'owner_type',
        'owner_id',
        'user_id',
        'name',
        'role',
        'sort_no',
        'created_at',
    ];

    protected $casts = [
        'owner_id' => 'integer',
        'user_id' => 'integer',
        'sort_no' => 'integer',
        'created_at' => 'datetime',
    ];
}

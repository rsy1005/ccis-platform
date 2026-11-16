<?php

namespace App\Models;

/**
 * 共享人员快照（biz_crew_member）。
 *
 * owner_type=DISPATCH_TASK / AMBULANCE_SHIFT，外部人员 user_id 可为空。
 */
class BizCrewMember extends Model
{
    /** owner_type：班组排班 */
    public const OWNER_AMBULANCE_SHIFT = 'AMBULANCE_SHIFT';

    /** owner_type：调度任务 */
    public const OWNER_DISPATCH_TASK = 'DISPATCH_TASK';

    /** 成员角色：司机 */
    public const ROLE_DRIVER = '司机';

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

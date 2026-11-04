<?php

namespace App\Models;

/**
 * 共享人员快照（biz_crew_member）。
 *
 * owner_type 区分业务来源：DISPATCH_TASK 调度任务 / AMBULANCE_SHIFT 班组排班。
 * 车辆监控只读班组排班（owner_type = AMBULANCE_SHIFT）下的班组成员。
 */
class CrewMember extends Model
{
    protected $table = 'biz_crew_member';

    /** owner_type：班组排班 */
    public const OWNER_AMBULANCE_SHIFT = 'AMBULANCE_SHIFT';

    /** 成员角色：司机 */
    public const ROLE_DRIVER = '司机';

    protected $fillable = [
        'owner_type',
        'owner_id',
        'user_id',
        'name',
        'role',
        'sort_no',
    ];
}

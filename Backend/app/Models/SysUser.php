<?php

namespace App\Models;

/**
 * 系统用户（sys_user）。
 *
 * 只读模型：调度任务详情需要展示调度员姓名快照。
 * 注意与框架自带的 users 表区分，故显式指定表名。
 */
class SysUser extends Model
{
    protected $table = 'sys_user';
}

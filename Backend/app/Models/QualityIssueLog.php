<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 质控问题状态流转日志（quality_issue_logs）。
 *
 * action：CREATE 登记 / PROCESS 整改处理 / CLOSE 关闭 / REOPEN 重开。
 */
class QualityIssueLog extends Model
{
    public const ACTION_CREATE = 'CREATE';

    public const ACTION_PROCESS = 'PROCESS';

    public const ACTION_CLOSE = 'CLOSE';

    public const ACTION_REOPEN = 'REOPEN';

    public $timestamps = false;

    protected $table = 'quality_issue_logs';

    protected $fillable = [
        'issue_id',
        'action',
        'detail',
        'operator',
        'operator_id',
        'created_at',
    ];

    protected $casts = [
        'issue_id' => 'integer',
        'operator_id' => 'integer',
        'created_at' => 'datetime:Y-m-d H:i:s',
    ];
}

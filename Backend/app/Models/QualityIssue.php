<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 质控问题（quality_issues，接口文档 06 §4.1）。
 *
 * 状态机：PENDING → PROCESSING → RESOLVED → CLOSED，RESOLVED/CLOSED 可重开回 PROCESSING；
 * source：MANUAL 手工登记 / RULE 规则触发（rule_id 指向来源规则）。
 */
class QualityIssue extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 'PENDING';

    public const STATUS_PROCESSING = 'PROCESSING';

    public const STATUS_RESOLVED = 'RESOLVED';

    public const STATUS_CLOSED = 'CLOSED';

    public const SOURCE_MANUAL = 'MANUAL';

    public const SOURCE_RULE = 'RULE';

    protected $table = 'quality_issues';

    protected $fillable = [
        'issue_no',
        'title',
        'description',
        'dept',
        'source',
        'rule_id',
        'status',
        'handler',
        'handler_id',
        'deadline',
        'process_remark',
        'created_by',
        'created_by_name',
    ];

    protected $casts = [
        'rule_id' => 'integer',
        'handler_id' => 'integer',
        'created_by' => 'integer',
        'deadline' => 'date:Y-m-d',
    ];

    protected $attributes = [
        'source' => self::SOURCE_MANUAL,
        'status' => self::STATUS_PENDING,
    ];

    /**
     * 状态流转日志（时间线倒序在 Service 处理）。
     */
    public function logs()
    {
        return $this->hasMany(QualityIssueLog::class, 'issue_id');
    }
}

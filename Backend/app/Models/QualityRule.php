<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 质控规则（quality_rules，接口文档 06 §4.3）。
 *
 * condition_json：{metric, operator, value}，指标与操作符取值由
 * RuleMetricRegistry / RuleConditionValidator 统一约束。
 */
class QualityRule extends Model
{
    use SoftDeletes;

    public const SEVERITY_REMIND = 'REMIND';

    public const SEVERITY_WARNING = 'WARNING';

    public const SEVERITY_BLOCK = 'BLOCK';

    protected $table = 'quality_rules';

    protected $fillable = [
        'name',
        'standard_id',
        'severity',
        'condition_json',
        'remark',
        'enabled',
        'created_by',
        'created_by_name',
    ];

    protected $casts = [
        'standard_id' => 'integer',
        'enabled' => 'integer',
        'created_by' => 'integer',
        'condition_json' => 'array',
    ];

    protected $attributes = [
        'severity' => self::SEVERITY_REMIND,
        'enabled' => 1,
    ];

    /**
     * 执行记录。
     */
    public function runs()
    {
        return $this->hasMany(QualityRuleRun::class, 'rule_id');
    }
}

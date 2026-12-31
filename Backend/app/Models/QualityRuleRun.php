<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 质控规则执行记录（quality_rule_runs）。
 *
 * run_type：MANUAL 手动试跑 / SCHEDULED 定时执行；matched：本次是否命中 1/0。
 */
class QualityRuleRun extends Model
{
    public const TYPE_MANUAL = 'MANUAL';

    public const TYPE_SCHEDULED = 'SCHEDULED';

    public const STATUS_SUCCESS = 'SUCCESS';

    public const STATUS_FAILED = 'FAILED';

    public $timestamps = false;

    protected $table = 'quality_rule_runs';

    protected $fillable = [
        'rule_id',
        'run_type',
        'status',
        'matched',
        'metric_value',
        'detail',
        'operator_id',
        'operator',
        'created_at',
    ];

    protected $casts = [
        'rule_id' => 'integer',
        'matched' => 'integer',
        'operator_id' => 'integer',
        'created_at' => 'datetime:Y-m-d H:i:s',
    ];
}

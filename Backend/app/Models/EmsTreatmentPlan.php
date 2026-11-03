<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 救治方案（ems_treatment_plan）。
 *
 * keywords / access_types 为 PostgreSQL text[]，不在此做 JSON 强转，
 * 匹配逻辑由救治方案服务按文本数组解析。
 */
class EmsTreatmentPlan extends Model
{
    protected $table = 'ems_treatment_plan';

    protected $fillable = [
        'plan_code',
        'title',
        'match_type',
        'keywords',
        'access_types',
        'content',
        'source',
        'version_no',
        'enabled',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function steps(): HasMany
    {
        return $this->hasMany(EmsTreatmentPlanStep::class, 'plan_id', 'id')->orderBy('seq');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 救治方案步骤（ems_treatment_plan_step）。
 */
class EmsTreatmentPlanStep extends Model
{
    protected $table = 'ems_treatment_plan_step';

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'plan_id',
        'seq',
        'title',
        'detail',
        'created_at',
    ];

    protected $casts = [
        'plan_id' => 'integer',
        'seq' => 'integer',
        'created_at' => 'datetime',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(EmsTreatmentPlan::class, 'plan_id', 'id');
    }
}

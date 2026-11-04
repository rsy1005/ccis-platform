<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 机构（org_organization）。
 *
 * 车辆监控只读机构名称，其余机构能力由机构管理模块落地。
 */
class Organization extends Model
{
    use SoftDeletes;

    protected $table = 'org_organization';

    protected $fillable = [
        'name',
    ];
}

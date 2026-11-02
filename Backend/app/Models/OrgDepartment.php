<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 科室（org_department）。
 *
 * 当前仅作为设备的关联展示数据（deptName）使用，字段按需补充。
 */
class OrgDepartment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'org_department';

    protected $fillable = [
        'org_id',
        'name',
        'code',
        'type',
        'status',
    ];
}

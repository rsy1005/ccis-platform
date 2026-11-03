<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 科室（org_department）。会诊接口只读名称，不提供维护入口。
 * 床位模块的 deptId / deptName 取自本表 id / name；sort_no 为床位/科室列表排序字段。
 */
class OrgDepartment extends Model
{
    use ApiSerializes, HasFactory;
    use SoftDeletes;

    protected $table = 'org_department';

    protected $fillable = [
        'org_id',
        'name',
        'code',
        'type',
        'status',
        'sort_no',
    ];
}

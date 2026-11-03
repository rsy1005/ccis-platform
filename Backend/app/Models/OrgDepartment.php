<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 科室（org_department）。会诊接口只读名称，不提供维护入口。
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
    ];
}

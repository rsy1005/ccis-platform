<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 机构（org_organization）。
 *
 * 本模块只读：事件列表/详情需要 targetOrgName 展示。
 * 机构（org_organization）。会诊接口只读名称，不提供维护入口。
 */
class OrgOrganization extends Model
{
    use ApiSerializes, HasFactory;
    use SoftDeletes;

    protected $table = 'org_organization';

    protected $fillable = [
        'org_code',
        'name',
        'short_name',
        'type',
        'level',
        'parent_id',
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 机构（org_organization）。
 *
 * 本模块只读：事件列表/详情需要 targetOrgName 展示。
 */
class OrgOrganization extends Model
{
    use SoftDeletes;

    protected $table = 'org_organization';
}

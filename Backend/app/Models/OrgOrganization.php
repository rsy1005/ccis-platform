<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 机构（org_organization）。
 *
 * 当前仅作为设备的关联展示数据（orgName）使用，字段按需补充。
 */
class OrgOrganization extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'org_organization';

    protected $fillable = [
        'org_code',
        'name',
        'type',
        'level',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'verify_at' => 'datetime',
    ];
}

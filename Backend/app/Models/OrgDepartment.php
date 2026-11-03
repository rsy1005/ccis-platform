<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 科室（org_department）。
 *
 * 系统管理「科室管理」页的维护对象；新增/修改只动本地可维护字段，
 * hip_* 平台同步字段只读，不由本模块写入。
 */
class OrgDepartment extends Model
{
    use ApiSerializes;
    use SoftDeletes;

    protected $table = 'org_department';

    protected $fillable = [
        'org_id',
        'name',
        'code',
        'type',
        'chief_id',
        'is_public',
        'is_work_unit',
        'description',
        'sort_no',
        'status',
        'version',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'is_work_unit' => 'boolean',
        'sort_no' => 'integer',
        'member_count' => 'integer',
        'version' => 'integer',
        'deleted_at' => 'datetime',
    ];

    /** 所属机构 */
    public function org(): BelongsTo
    {
        return $this->belongsTo(OrgOrganization::class, 'org_id');
    }

    /** 科室负责人 */
    public function chief(): BelongsTo
    {
        return $this->belongsTo(User::class, 'chief_id');
    }
}

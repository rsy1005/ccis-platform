<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 科室（org_department）。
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
        'chief_id',
        'is_public',
        'is_work_unit',
        'sort_no',
        'description',
        'status',
        'member_count',
        'version',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'org_id' => 'integer',
        'chief_id' => 'integer',
        'is_public' => 'boolean',
        'is_work_unit' => 'boolean',
        'sort_no' => 'integer',
        'member_count' => 'integer',
        'version' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
        'deleted_at' => 'datetime',
    ];

    public function org(): BelongsTo
    {
        return $this->belongsTo(OrgOrganization::class, 'org_id', 'id');
    }

    public function chief(): BelongsTo
    {
        return $this->belongsTo(User::class, 'chief_id', 'id');
    }
}

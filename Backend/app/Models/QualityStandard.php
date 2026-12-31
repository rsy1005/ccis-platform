<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 质控标准（quality_standards，接口文档 06 §4.2）。
 *
 * enabled：1 启用 / 0 停用；被质控规则引用时删除将返回 409。
 */
class QualityStandard extends Model
{
    use SoftDeletes;

    public const ENABLED = 1;

    public const DISABLED = 0;

    protected $table = 'quality_standards';

    protected $fillable = [
        'code',
        'name',
        'category',
        'content',
        'basis',
        'enabled',
        'sort',
        'created_by',
        'created_by_name',
    ];

    protected $casts = [
        'enabled' => 'integer',
        'sort' => 'integer',
        'created_by' => 'integer',
    ];

    protected $attributes = [
        'enabled' => self::ENABLED,
        'sort' => 0,
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 床位（bed_bed）。
 *
 * 当前仅作为设备的关联展示数据（bedNo）使用，字段按需补充。
 */
class BedBed extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'bed_bed';

    protected $fillable = [
        'bed_no',
        'org_id',
        'dept_id',
        'bed_type',
        'bed_status',
    ];
}

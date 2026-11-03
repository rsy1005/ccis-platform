<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 转诊记录（trf_transfer）。
 *
 * 本模块只读：事件作废前检查是否存在进行中的关联转诊。
 */
class TrfTransfer extends Model
{
    use SoftDeletes;

    protected $table = 'trf_transfer';
}

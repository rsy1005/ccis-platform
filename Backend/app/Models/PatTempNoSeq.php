<?php

namespace App\Models;

/**
 * 临时编号序列与预留（pat_temp_no_seq）。
 *
 * 编号规则 TMP{yyyyMMdd}{4 位序号}；预留 30 分钟超时回收，
 * 已使用（USED）的编号永不复用。
 */
class PatTempNoSeq extends Model
{
    protected $table = 'pat_temp_no_seq';

    /** 已预留 */
    public const STATUS_RESERVED = 'RESERVED';

    /** 已占用 */
    public const STATUS_USED = 'USED';

    /** 已回收 */
    public const STATUS_RELEASED = 'RELEASED';

    /** 表内只有 created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'temp_no',
        'temp_date',
        'seq',
        'client_request_id',
        'reserved_token',
        'status',
        'reserved_at',
        'reserved_until',
        'used_at',
        'patient_id',
        'created_at',
    ];

    protected $casts = [
        'temp_date' => 'date',
        'reserved_at' => 'datetime',
        'reserved_until' => 'datetime',
        'used_at' => 'datetime',
        'created_at' => 'datetime',
        'seq' => 'integer',
        'patient_id' => 'integer',
    ];
}

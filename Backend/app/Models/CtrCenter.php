<?php

namespace App\Models;

/**
 * 五大中心主档（ctr_center）。
 *
 * center_code 唯一，由数据库 CHECK 约束限定为
 * CHEST / STROKE / TRAUMA / MATERNAL / NEONATAL；
 * 本表仅有配置态字段，无 created_at/updated_at、无软删除。
 */
class CtrCenter extends Model
{
    public const CENTER_CHEST = 'CHEST';
    public const CENTER_STROKE = 'STROKE';
    public const CENTER_TRAUMA = 'TRAUMA';
    public const CENTER_MATERNAL = 'MATERNAL';
    public const CENTER_NEONATAL = 'NEONATAL';

    /** 中心编码全集（与数据库 CHECK 约束一致，供参数校验复用）。 */
    public const CENTER_CODES = [
        self::CENTER_CHEST,
        self::CENTER_STROKE,
        self::CENTER_TRAUMA,
        self::CENTER_MATERNAL,
        self::CENTER_NEONATAL,
    ];

    /** 无时间戳：ctr_center 表不含 created_at/updated_at。 */
    public $timestamps = false;

    protected $table = 'ctr_center';

    protected $fillable = [
        'center_code',
        'name',
        'dept_id',
        'report_configured',
        'duty_doctor_id',
        'enabled',
        'sort_no',
    ];

    protected $casts = [
        'report_configured' => 'boolean',
        'enabled' => 'boolean',
        'dept_id' => 'integer',
        'duty_doctor_id' => 'integer',
        'sort_no' => 'integer',
    ];
}
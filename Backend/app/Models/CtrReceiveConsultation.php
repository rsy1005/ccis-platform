<?php

namespace App\Models;

/**
 * 中心接收会诊（ctr_receive_consultation）。
 *
 * 120 车 / 下级机构发起的会诊申请，患者与发起人信息冗余存于本表；
 * source 由数据库 CHECK 约束限定 AMBULANCE / GRASSROOTS，
 * status 限定 PENDING / PROCESSING / PROCESSED；无软删除。
 */
class CtrReceiveConsultation extends Model
{
    public const SOURCE_AMBULANCE = 'AMBULANCE';
    public const SOURCE_GRASSROOTS = 'GRASSROOTS';

    public const STATUS_PENDING = 'PENDING';
    public const STATUS_PROCESSING = 'PROCESSING';
    public const STATUS_PROCESSED = 'PROCESSED';

    protected $table = 'ctr_receive_consultation';

    protected $fillable = [
        'consult_no',
        'center_id',
        'source',
        'source_name',
        'patient_id',
        'patient_name',
        'gender',
        'age',
        'chief_complaint',
        'initiator_id',
        'initiator_name',
        'status',
        'handler_id',
        'handler_name',
        'handled_at',
        'note',
        'org_id',
        'version',
    ];

    protected $casts = [
        'center_id' => 'integer',
        'patient_id' => 'integer',
        'age' => 'integer',
        'initiator_id' => 'integer',
        'handler_id' => 'integer',
        'org_id' => 'integer',
        'handled_at' => 'datetime',
        'version' => 'integer',
    ];
}
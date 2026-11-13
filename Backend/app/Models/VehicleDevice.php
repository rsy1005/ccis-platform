<?php

namespace App\Models;

/**
 * 车载设备（ems_vehicle_device）。
 *
 * 设备由外部平台同步绑定，本系统只读；设备在线状态由
 * /internal/v1/vehicles/{id}/devices/status 上报刷新。
 */
class VehicleDevice extends Model
{
    protected $table = 'ems_vehicle_device';

    protected $fillable = [
        'ambulance_id',
        'device_code',
        'device_type',
        'name',
        'online',
        'stream_url',
        'stream_expire_at',
        'last_online_at',
        // ext_source/ext_id/synced_at 已确认存在于真实表（只读探查 information_schema），
        // V-01/C-04 同步需写入（主系统调用模拟器接口文档 §5.8/§5.12）
        'ext_source',
        'ext_id',
        'synced_at',
        'sync_status',
    ];

    protected $casts = [
        'online' => 'boolean',
        'stream_expire_at' => 'datetime',
        'last_online_at' => 'datetime',
        'synced_at' => 'datetime',
    ];
}

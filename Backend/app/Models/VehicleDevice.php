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
        'sync_status',
    ];

    protected $casts = [
        'online' => 'boolean',
        'stream_expire_at' => 'datetime',
        'last_online_at' => 'datetime',
    ];
}

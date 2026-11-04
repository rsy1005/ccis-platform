<?php

namespace App\Models;

/**
 * 车辆轨迹点（ems_vehicle_track）。
 *
 * 追加型日志表（仅 created_at，无 updated_at），由车载设备经
 * /internal/v1/vehicles/{id}/track 批量写入；
 * 幂等建议以 (ambulance_id, located_at) 唯一索引兜底（见数据库变更记录）。
 */
class VehicleTrack extends Model
{
    protected $table = 'ems_vehicle_track';

    protected $fillable = [
        'ambulance_id',
        'task_id',
        'located_at',
        'longitude',
        'latitude',
        'speed',
        'direction',
        'accuracy',
        'source',
    ];

    protected $casts = [
        'task_id' => 'integer',
        'located_at' => 'datetime',
        'longitude' => 'float',
        'latitude' => 'float',
        'speed' => 'float',
        'direction' => 'integer',
        'accuracy' => 'float',
    ];
}

<?php

namespace App\Models;

use App\Models\Casts\PgTextArray;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 救护车台账（ems_ambulance）。
 *
 * 台账由 120/车队平台同步，本系统只读、不提供新增/修改/删除入口。
 * 当班司机与车组（current_driver_* / crew_names）、最新定位
 * （last_location_*）为冗余快照，在轨迹上报/平台同步时刷新。
 */
class Ambulance extends Model
{
    use SoftDeletes;

    protected $table = 'ems_ambulance';

    protected $fillable = [
        'vehicle_code',
        'plate_no',
        'org_id',
        'vehicle_type',
        'model',
        'status',
        'online',
        'current_driver_id',
        'current_driver_name',
        'crew_names',
        'last_location_lng',
        'last_location_lat',
        'last_located_at',
        'ext_source',
        'ext_id',
        'synced_at',
        'sync_status',
    ];

    protected $casts = [
        'online' => 'boolean',
        'crew_names' => PgTextArray::class,
        'last_location_lng' => 'float',
        'last_location_lat' => 'float',
        'synced_at' => 'datetime',
        'last_located_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'org_id');
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(AmbulanceShift::class, 'ambulance_id');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(VehicleDevice::class, 'ambulance_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(DispatchTask::class, 'ambulance_id');
    }
}

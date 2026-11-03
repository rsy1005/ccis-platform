<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 救护车台账（ems_ambulance）。
 */
class EmsAmbulance extends Model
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
        'last_location_lng',
        'last_location_lat',
        'last_located_at',
        'ext_source',
        'ext_id',
        'synced_at',
        'sync_status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'online' => 'boolean',
        'last_location_lng' => 'float',
        'last_location_lat' => 'float',
        'last_located_at' => 'datetime',
        'synced_at' => 'datetime',
        'deleted_at' => 'datetime',
        'org_id' => 'integer',
        'current_driver_id' => 'integer',
    ];

    public function dispatchTasks(): HasMany
    {
        return $this->hasMany(EmsDispatchTask::class, 'ambulance_id', 'id');
    }
}

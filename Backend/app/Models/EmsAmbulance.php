<?php

namespace App\Models;

use App\Models\Casts\PgTextArray;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 救护车台账（ems_ambulance）。
 *
 * 台账由 120/车队平台同步，本系统只读；当班司机/车组与最新定位为冗余快照。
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
        'crew_names',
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
        'crew_names' => PgTextArray::class,
        'last_location_lng' => 'float',
        'last_location_lat' => 'float',
        'last_located_at' => 'datetime',
        'synced_at' => 'datetime',
        'deleted_at' => 'datetime',
        'org_id' => 'integer',
        'current_driver_id' => 'integer',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(OrgOrganization::class, 'org_id');
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(AmbulanceShift::class, 'ambulance_id');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(VehicleDevice::class, 'ambulance_id');
    }

    public function dispatchTasks(): HasMany
    {
        return $this->hasMany(EmsDispatchTask::class, 'ambulance_id', 'id');
    }
}

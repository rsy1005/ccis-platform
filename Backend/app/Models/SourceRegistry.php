<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 来源注册表记录。
 */
class SourceRegistry extends Model
{
    protected $table = 'source_registry';

    protected $fillable = [
        'source_system_id',
        'county_id',
        'org_id',
        'source_type',
        'contract_id',
        'credential',
        'adapter_type',
        'schema_version',
        'enabled',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];

    /** 该来源当前是否可接受数据 */
    public function isUsable(): bool
    {
        return (bool) $this->enabled;
    }
}

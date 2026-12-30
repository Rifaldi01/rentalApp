<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CentralIntegrationCache extends Model
{
    protected $table = 'central_integration_cache';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'configuration' => 'encrypted:array',
            'config_version' => 'integer',
            'management_enabled' => 'boolean',
            'hub_active' => 'boolean',
            'pulled_at' => 'datetime',
            'last_attempt_at' => 'datetime',
        ];
    }
}

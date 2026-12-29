<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntegrationAccessoryMapping extends Model
{
    protected $guarded = [];

    public function accessory(): BelongsTo
    {
        return $this->belongsTo(Accessories::class, 'accessories_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntegrationTransferLine extends Model
{
    protected $guarded = [];

    protected $casts = ['metadata' => 'array'];

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(IntegrationTransfer::class, 'integration_transfer_id');
    }
}

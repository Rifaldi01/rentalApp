<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IntegrationTransfer extends Model
{
    protected static function booted(): void
    {
        static::creating(function (self $transfer) {
            if (blank($transfer->transfer_uuid)) {
                do {
                    $code = 'REQ-'.strtoupper(bin2hex(random_bytes(8)));
                } while (static::where('transfer_uuid', $code)->exists());

                $transfer->transfer_uuid = $code;
            }
        });

        static::created(function (self $transfer) {
            if ($transfer->direction !== 'incoming') {
                return;
            }

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($transfer) {
                event(new \App\Events\IntegrationTransferUpdated($transfer));
            });
        });

        static::updated(function (self $transfer) {
            if (!$transfer->wasChanged('status') || $transfer->status !== 'return_requested' || $transfer->direction !== 'incoming') {
                return;
            }

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($transfer) {
                event(new \App\Events\IntegrationTransferUpdated($transfer));
            });
        });
        static::created(function (self $transfer) {
            if ($transfer->direction !== 'incoming') {
                return;
            }

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($transfer) {
                \App\Support\IntegrationPush::send(
                    \App\Models\User::role('employe')->get(),
                    'Permintaan barang baru',
                    'Ada permintaan barang dari '.(IntegrationPartner::where('system_code', $transfer->requester_system)->value('name') ?: $transfer->requester_system).'.',
                    route('employe.integration.incoming'),
                    'rental-transfer-'.$transfer->transfer_uuid
                );
            });
        });

        static::updated(function (self $transfer) {
            if (!$transfer->wasChanged('status')) {
                return;
            }

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($transfer) {
                if ($transfer->direction === 'incoming' && $transfer->status === 'return_requested') {
                    \App\Support\IntegrationPush::send(
                        \App\Models\User::role('employe')->get(),
                        'Permintaan retur barang',
                        'Ada pengajuan retur barang dari '.(IntegrationPartner::where('system_code', $transfer->requester_system)->value('name') ?: $transfer->requester_system).'.',
                        route('employe.integration.incoming'),
                        'rental-return-'.$transfer->transfer_uuid
                    );
                    return;
                }

                if ($transfer->direction === 'outgoing' && in_array($transfer->status, ['shipped', 'rejected'], true) && $transfer->requested_by) {
                    $approved = $transfer->status === 'shipped';
                    \App\Support\IntegrationPush::send(
                        \App\Models\User::whereKey($transfer->requested_by)->get(),
                        $approved ? 'Permintaan barang disetujui' : 'Permintaan barang ditolak',
                        $approved
                            ? 'Permintaan barang Anda telah disetujui oleh '.(IntegrationPartner::where('system_code', $transfer->provider_system)->value('name') ?: $transfer->provider_system).'.'
                            : 'Permintaan barang Anda ditolak oleh '.(IntegrationPartner::where('system_code', $transfer->provider_system)->value('name') ?: $transfer->provider_system).'.',
                        route('employe.integration.outgoing'),
                        'rental-result-'.$transfer->transfer_uuid
                    );
                }
            });
        });
    }

    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
        'approved_at' => 'datetime',
        'shipped_at' => 'datetime',
        'received_at' => 'datetime',
        'returned_at' => 'datetime',
        'stock_moved_at' => 'datetime',
        'stock_returned_at' => 'datetime',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(IntegrationTransferLine::class);
    }

    public function scopeIncoming($query)
    {
        return $query->where('direction', 'incoming');
    }

    public function scopeOutgoing($query)
    {
        return $query->where('direction', 'outgoing');
    }
}

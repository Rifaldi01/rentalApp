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
                try {
                event(new \App\Events\IntegrationTransferUpdated($transfer));
            } catch (\Throwable $exception) {
                \Illuminate\Support\Facades\Log::error('Broadcast event gagal; proses Web Push tetap dilanjutkan.', [
                    'transfer_id' => $transfer->id,
                    'transfer_uuid' => $transfer->transfer_uuid,
                    'error' => $exception->getMessage(),
                ]);
            }
            });
        });

        static::updated(function (self $transfer) {
            if (!$transfer->wasChanged('status') || $transfer->status !== 'return_requested' || $transfer->direction !== 'incoming') {
                return;
            }

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($transfer) {
                try {
                event(new \App\Events\IntegrationTransferUpdated($transfer));
            } catch (\Throwable $exception) {
                \Illuminate\Support\Facades\Log::error('Broadcast event gagal; proses Web Push tetap dilanjutkan.', [
                    'transfer_id' => $transfer->id,
                    'transfer_uuid' => $transfer->transfer_uuid,
                    'error' => $exception->getMessage(),
                ]);
            }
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
                $messages = [
                    'pending' => ['Permintaan barang diterima', 'Aplikasi tujuan telah menerima permintaan barang.'],
                    'approved' => ['Permintaan barang disetujui', 'Permintaan barang telah disetujui.'],
                    'rejected' => ['Permintaan barang ditolak', 'Permintaan barang telah ditolak.'],
                    'preparing' => ['Barang sedang disiapkan', 'Permintaan barang sedang diproses oleh gudang.'],
                    'shipped' => ['Barang telah dikirim', 'Barang untuk permintaan ini telah dikirim.'],
                    'received' => ['Barang telah diterima', 'Penerimaan barang telah dikonfirmasi.'],
                    'return_requested' => ['Permintaan retur diajukan', 'Ada perubahan status pengajuan retur barang.'],
                    'return_accepted' => ['Permintaan retur disetujui', 'Pengajuan retur barang telah disetujui.'],
                    'returned' => ['Retur barang selesai', 'Proses retur barang telah selesai.'],
                    'cancelled' => ['Permintaan dibatalkan', 'Permintaan barang ini telah dibatalkan.'],
                ][$transfer->status] ?? null;

                if (!$messages) {
                    return;
                }

                $partnerCode = $transfer->direction === 'incoming'
                    ? (string) $transfer->requester_system
                    : (string) $transfer->provider_system;
                $partnerName = IntegrationPartner::where('system_code', $partnerCode)->value('name') ?: $partnerCode;
                $title = $messages[0];
                $body = $messages[1].' Partner: '.$partnerName.'.';

                if ($transfer->direction === 'incoming') {
                    \App\Support\IntegrationPush::send(
                        \App\Models\User::role('employe')->get(),
                        $title,
                        $body,
                        route('employe.integration.incoming'),
                        'rental-transfer-'.$transfer->transfer_uuid.'-'.$transfer->status
                    );
                    return;
                }

                if ($transfer->requested_by) {
                    \App\Support\IntegrationPush::send(
                        \App\Models\User::whereKey($transfer->requested_by)->get(),
                        $title,
                        $body,
                        route('employe.integration.outgoing'),
                        'rental-result-'.$transfer->transfer_uuid.'-'.$transfer->status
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

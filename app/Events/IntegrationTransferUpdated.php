<?php

namespace App\Events;

use App\Models\IntegrationTransfer;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class IntegrationTransferUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public IntegrationTransfer $transfer) {}

    public function broadcastOn(): array
    {
        if ($this->transfer->direction === 'incoming') {
            return [new PrivateChannel('integration.rental.employe')];
        }

        return $this->transfer->requested_by
            ? [new PrivateChannel('integration.rental.user.'.$this->transfer->requested_by)]
            : [];
    }

    public function broadcastAs(): string
    {
        return match ($this->transfer->status) {
            'return_requested' => 'integration.transfer.return.requested',
            'shipped' => 'integration.transfer.shipped',
            'rejected' => 'integration.transfer.rejected',
            'received' => 'integration.transfer.received',
            default => 'integration.transfer.requested',
        };
    }

    public function broadcastWith(): array
    {
        return [
            'transfer_id' => (int) $this->transfer->id,
            'direction' => (string) $this->transfer->direction,
            'status' => (string) $this->transfer->status,
        ];
    }
}

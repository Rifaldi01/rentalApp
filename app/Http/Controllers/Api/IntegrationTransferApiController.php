<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IntegrationAccessoryMapping;
use App\Models\IntegrationItemMapping;
use App\Models\IntegrationTransfer;
use App\Models\Accessories;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IntegrationTransferApiController extends Controller
{
    public function catalog(Request $request)
    {
        $partner = $request->attributes->get('integration_partner');
        $remoteSystem = $partner?->system_code ?? 'penjualan';
        $canRequestAccessories = !$partner || $partner->allows('request_accessories');
        $canRequestItems = !$partner || $partner->allows('request_items');

        $accessories = ($canRequestAccessories ? IntegrationAccessoryMapping::with('accessory') : IntegrationAccessoryMapping::whereRaw('1 = 0')->with('accessory'))
            ->where('remote_system', $remoteSystem)
            ->get()
            ->filter(fn ($mapping) => $mapping->accessory && (int) $mapping->accessory->stok > 0)
            ->map(fn ($mapping) => [
                'item_type' => 'accessory',
                'remote_item_id' => (int) $mapping->accessories_id,
                'integration_uuid' => $mapping->integration_uuid,
                'name' => $mapping->accessory->name,
                'quantity' => (int) $mapping->accessory->stok,
            ])->values();

        $items = ($canRequestItems ? Item::query() : Item::whereRaw('1 = 0'))
            ->where('is_external', false)
            ->where('status', 0)
            ->whereNotNull('no_seri')
            ->get()
            ->filter(fn ($item) => trim((string) $item->no_seri) !== '' && !IntegrationTransfer::whereIn('status', ['pending', 'approved', 'preparing', 'shipped'])
                ->whereHas('lines', fn ($query) => $query->where('item_type', 'item')->where('serial_number', $item->no_seri))->exists())
            ->map(fn ($item) => [
                'item_type' => 'item',
                'remote_item_id' => (int) $item->id,
                'name' => $item->name,
                'category_name' => $item->cat?->name,
                'serial_number' => $item->no_seri,
                'quantity' => 1,
            ])->values();

        return response()->json([
            'system' => 'rental',
            'generated_at' => now()->toISOString(),
            'accessories' => $accessories,
            'items' => $items,
            // Mapping catalog contains all accessories, including zero-stock entries.
            'mapping_accessories' => ($canRequestAccessories ? Accessories::query()->orderBy('name')->get(['id', 'name'])->map(fn ($accessory) => [
                'remote_item_id' => (int) $accessory->id,
                'name' => $accessory->name,
                'code' => null,
            ])->values() : collect()),
        ]);
    }

    public function store(Request $request)
    {
        $partner = $request->attributes->get('integration_partner');
        $data = $request->validate([
            'transfer_uuid' => ['required', 'string', 'max:36', 'regex:/^(?:[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}|REQ-[A-F0-9]{16})$/'],
            'requester_system' => ['required', 'string', 'max:50', Rule::in([$partner?->system_code ?? 'penjualan'])],
            'provider_system' => ['required', Rule::in(['rental'])],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_type' => ['required', Rule::in(['accessory', 'item'])],
            'lines.*.remote_item_id' => ['required', 'integer', 'min:1'],
            'lines.*.integration_uuid' => ['nullable', 'uuid'],
            'lines.*.name' => ['required', 'string', 'max:255'],
            'lines.*.serial_number' => ['nullable', 'string', 'max:100'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        foreach ($data['lines'] as $index => $line) {
            if ($partner) {
                $permission = $line['item_type'] === 'accessory' ? 'request_accessories' : 'request_items';
                abort_unless($partner->allows($permission), 403, 'This integration partner is not allowed to request this item type.');
            }
        }

        $mappedLines = [];
        $itemSerials = [];
        foreach ($data['lines'] as $index => $line) {
            if ($line['item_type'] === 'item') {
                if (empty($line['serial_number']) || (int) $line['quantity'] !== 1) {
                    return response()->json([
                        'message' => 'Setiap Item harus memiliki nomor seri dan quantity satu.',
                        'line' => $index,
                    ], 422);
                }

                if (in_array($line['serial_number'], $itemSerials, true)) {
                    return response()->json(['message' => 'Nomor seri Item tidak boleh duplikat.', 'line' => $index], 422);
                }
                $itemSerials[] = $line['serial_number'];

                $item = Item::whereKey($line['remote_item_id'])
                    ->where('no_seri', $line['serial_number'])
                    ->lockForUpdate()
                    ->first();

                $reserved = IntegrationTransfer::whereIn('status', ['pending', 'approved', 'preparing', 'shipped'])
                    ->whereHas('lines', fn ($query) => $query->where('item_type', 'item')
                        ->where('serial_number', $line['serial_number']))
                    ->exists();
                if ($reserved) {
                    return response()->json([
                        'message' => 'Item nomor seri '.$line['serial_number'].' sudah berada dalam permintaan transfer aktif.',
                        'line' => $index,
                    ], 409);
                }

                if (!$item || $item->is_external || (int) $item->status !== 0) {
                    return response()->json([
                        'message' => 'Mapping Item tidak ditemukan, nomor seri tidak cocok, atau Item sedang tidak tersedia.',
                        'line' => $index,
                    ], 422);
                }

                $line['item_id'] = $item->id;
                $line['accessories_id'] = null;
            } else {
                // For a Penjualan -> Rental request, remote_item_id comes from
                // Rental's catalog and therefore contains the local Rental accessories_id.
                // remote_accessories_id is the ID in PenjualanApp and must not be used here.
                $mapping = IntegrationAccessoryMapping::query()
                    ->where('integration_uuid', $line['integration_uuid'])
                    ->where('remote_system', $data['requester_system'])
                    ->where('accessories_id', $line['remote_item_id'])
                    ->first();

                if (!$mapping) {
                    return response()->json([
                        'message' => 'Mapping Accessories tidak ditemukan.',
                        'line' => $index,
                    ], 422);
                }

                $line['accessories_id'] = $mapping->accessories_id;
                $line['item_id'] = null;
            }

            $mappedLines[] = $line;
        }

        $requestHash = hash('sha256', json_encode([
            'requester_system' => $data['requester_system'],
            'provider_system' => $data['provider_system'],
            'reference' => $data['reference'] ?? null,
            'notes' => $data['notes'] ?? null,
            'lines' => $data['lines'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        try {
            $transfer = DB::transaction(function () use ($data, $mappedLines, $requestHash) {
                $existing = IntegrationTransfer::where('transfer_uuid', $data['transfer_uuid'])
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    abort_unless(
                        hash_equals((string) data_get($existing->metadata, 'request_hash'), $requestHash),
                        409,
                        'Transfer UUID sudah digunakan dengan payload berbeda.'
                    );

                    return $existing->load('lines');
                }

                $transfer = IntegrationTransfer::create([
                    'transfer_uuid' => $data['transfer_uuid'],
                    'direction' => 'incoming',
                    'requester_system' => $data['requester_system'],
                    'provider_system' => 'rental',
                    'status' => 'pending',
                    'reference' => $data['reference'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'metadata' => [
                        'received_via_api' => true,
                        'request_hash' => $requestHash,
                    ],
                ]);

                foreach ($mappedLines as $line) {
                    $transfer->lines()->create([
                        'item_type' => $line['item_type'],
                        'remote_item_id' => $line['remote_item_id'],
                        'accessories_id' => $line['accessories_id'],
                        'item_id' => $line['item_id'],
                        'integration_uuid' => $line['integration_uuid'],
                        'name' => $line['name'],
                        'serial_number' => $line['serial_number'] ?? null,
                        'quantity' => $line['quantity'],
                    ]);
                }

                return $transfer->load('lines');
            }, 3);
        } catch (QueryException $exception) {
            $existing = IntegrationTransfer::with('lines')
                ->where('transfer_uuid', $data['transfer_uuid'])
                ->first();

            if (!$existing || !hash_equals((string) data_get($existing->metadata, 'request_hash'), $requestHash)) {
                throw $exception;
            }

            $transfer = $existing;
        }

        return response()->json([
            'message' => 'Transfer request accepted.',
            'transfer_uuid' => $transfer->transfer_uuid,
            'status' => $transfer->status,
        ], 202);
    }

    public function updateStatus(Request $request, string $uuid)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected', 'preparing', 'shipped', 'received', 'return_requested', 'return_accepted', 'returned', 'cancelled'])],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $partner = $request->attributes->get('integration_partner');
        $partnerCode = $partner?->system_code;
        $result = DB::transaction(function () use ($data, $uuid, $partnerCode) {
            $transfer = IntegrationTransfer::where('transfer_uuid', $uuid)
                ->lockForUpdate()
                ->firstOrFail();
            $expectedPartner = $transfer->direction === 'outgoing' ? $transfer->provider_system : $transfer->requester_system;
            abort_unless($partnerCode ? $expectedPartner === $partnerCode : $expectedPartner === 'penjualan', 403, 'Integration partner is not allowed to update this transfer.');

            if ($transfer->status === $data['status']) {
                return ['transfer' => $transfer, 'changed' => false];
            }

            $outgoingTransitions = [
                'pending' => ['approved', 'shipped', 'rejected', 'cancelled'],
                'approved' => ['preparing', 'shipped', 'cancelled'],
                'preparing' => ['shipped', 'cancelled'],
                'return_requested' => ['return_accepted'],
            ];
            $incomingTransitions = [
                'shipped' => ['received'],
                'received' => ['return_requested'],
                'return_requested' => ['return_accepted'],
            ];

            $transitions = $transfer->direction === 'outgoing'
                ? $outgoingTransitions
                : $incomingTransitions;

            abort_unless(
                in_array($data['status'], $transitions[$transfer->status] ?? [], true),
                422,
                'Invalid transfer status transition.'
            );

            if ($transfer->direction === 'outgoing' && $data['status'] === 'return_accepted') {
                abort_if($transfer->stock_returned_at, 409, 'Stok retur sudah pernah diproses.');
                foreach ($transfer->lines as $line) {
                    if ($line->item_type === 'accessory') {
                        $accessory = Accessories::whereKey($line->accessories_id)->lockForUpdate()->firstOrFail();
                        abort_if((int) $accessory->stok < (int) $line->quantity, 422, 'Stok '.$accessory->name.' tidak cukup untuk retur.');
                        $accessory->decrement('stok', (int) $line->quantity);
                        $accessory->decrement('stok_all', (int) $line->quantity);
                    } else {
                        $item = Item::whereKey($line->item_id)->lockForUpdate()->firstOrFail();
                        abort_unless(!$item->is_external, 422, 'Item tidak berada pada stok RentalDND.');
                        $item->update(['is_external' => true]);
                    }
                }
                $transfer->stock_returned_at = now();
            }


            $updates = ['status' => $data['status']];
            if ($transfer->stock_returned_at) $updates['stock_returned_at'] = $transfer->stock_returned_at;
            if (in_array($data['status'], ['approved', 'shipped'], true)) $updates['approved_at'] = now();
            if ($data['status'] === 'shipped') $updates['shipped_at'] = now();
            if ($data['status'] === 'received') $updates['received_at'] = now();
            if (in_array($data['status'], ['return_requested', 'return_accepted', 'returned'], true)) $updates['returned_at'] = $data['status'] === 'return_accepted' ? now() : ($transfer->returned_at ?? null);
            if (isset($data['reference'])) $updates['reference'] = $data['reference'];
            if (isset($data['notes'])) $updates['notes'] = $data['notes'];

            $transfer->update($updates);

            return ['transfer' => $transfer->fresh(), 'changed' => true];
        });

        $transfer = $result['transfer'];
        if ($result['changed']) {
            event(new \App\Events\IntegrationTransferUpdated($transfer));
        }

        return response()->json([
            'transfer_uuid' => $transfer->transfer_uuid,
            'status' => $transfer->status,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Accessories;
use App\Models\IntegrationAccessoryMapping;
use App\Models\IntegrationItemMapping;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IntegrationMappingApiController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $partner = $request->attributes->get('integration_partner');
        $remoteSystem = $partner?->system_code ?? 'penjualan';
        $data = $request->validate([
            'item_type' => ['required', Rule::in(['accessory', 'item'])],
            'integration_uuid' => ['required', 'uuid'],
            'local_item_id' => ['required', 'integer', 'min:1'],
            'remote_item_id' => ['required', 'integer', 'min:1'],
            'serial_number' => ['nullable', 'string', 'max:100'],
        ]);

        if ($partner) {
            $permission = $data['item_type'] === 'accessory' ? 'request_accessories' : 'request_items';
            abort_unless($partner->allows($permission), 403, 'Integration partner is not allowed to map this item type.');
        }

        return DB::transaction(function () use ($data, $remoteSystem) {
            if ($data['item_type'] === 'accessory') {
                abort_unless(Accessories::whereKey($data['local_item_id'])->exists(), 422, 'Accessories Rental tidak ditemukan.');
                abort_if(IntegrationItemMapping::where('integration_uuid', $data['integration_uuid'])->exists(), 409, 'UUID sudah dipakai mapping Item.');

                $mapping = IntegrationAccessoryMapping::where('remote_system', $remoteSystem)
                    ->where(function ($query) use ($data) {
                        $query->where('accessories_id', $data['local_item_id'])
                            ->orWhere('remote_accessories_id', $data['remote_item_id'])
                            ->orWhere('integration_uuid', $data['integration_uuid']);
                    })->lockForUpdate()->first();

                if ($mapping && ((int) $mapping->accessories_id !== (int) $data['local_item_id']
                    || (int) $mapping->remote_accessories_id !== (int) $data['remote_item_id'])) {
                    return response()->json(['message' => 'ID Accessories sudah terhubung ke barang lain.'], 409);
                }

                if ($mapping && IntegrationAccessoryMapping::where('integration_uuid', $data['integration_uuid'])->where('id', '!=', $mapping->id)->exists()) {
                    return response()->json(['message' => 'UUID sudah dipakai mapping Accessories lain.'], 409);
                }

                if ($mapping) {
                    $mapping->update(['integration_uuid' => $data['integration_uuid']]);
                } else {
                    $mapping = IntegrationAccessoryMapping::create([
                        'integration_uuid' => $data['integration_uuid'],
                        'remote_system' => $remoteSystem,
                        'accessories_id' => $data['local_item_id'],
                        'remote_accessories_id' => $data['remote_item_id'],
                    ]);
                }
            } else {
                if (empty($data['serial_number'])) {
                    return response()->json(['message' => 'Nomor seri wajib untuk mapping Item.'], 422);
                }

                abort_unless(Item::whereKey($data['local_item_id'])->where('no_seri', $data['serial_number'])->exists(), 422, 'Item Rental atau nomor seri tidak cocok.');
                abort_if(IntegrationAccessoryMapping::where('integration_uuid', $data['integration_uuid'])->exists(), 409, 'UUID sudah dipakai mapping Accessories.');

                $mapping = IntegrationItemMapping::where('remote_system', $remoteSystem)
                    ->where(function ($query) use ($data) {
                        $query->where('item_id', $data['local_item_id'])
                            ->orWhere('remote_item_id', $data['remote_item_id'])
                            ->orWhere('serial_number', $data['serial_number'])
                            ->orWhere('integration_uuid', $data['integration_uuid']);
                    })->lockForUpdate()->first();

                if ($mapping && ((int) $mapping->item_id !== (int) $data['local_item_id']
                    || (int) $mapping->remote_item_id !== (int) $data['remote_item_id']
                    || $mapping->serial_number !== $data['serial_number'])) {
                    return response()->json(['message' => 'ID Item atau nomor seri sudah terhubung ke barang lain.'], 409);
                }

                if ($mapping && IntegrationItemMapping::where('integration_uuid', $data['integration_uuid'])->where('id', '!=', $mapping->id)->exists()) {
                    return response()->json(['message' => 'UUID sudah dipakai mapping Item lain.'], 409);
                }

                if ($mapping) {
                    $mapping->update(['integration_uuid' => $data['integration_uuid']]);
                } else {
                    $mapping = IntegrationItemMapping::create([
                        'integration_uuid' => $data['integration_uuid'],
                        'remote_system' => $remoteSystem,
                        'item_id' => $data['local_item_id'],
                        'remote_item_id' => $data['remote_item_id'],
                        'serial_number' => $data['serial_number'],
                    ]);
                }
            }

            return response()->json([
                'message' => 'Mapping berhasil disinkronkan.',
                'integration_uuid' => $mapping->integration_uuid,
                'item_type' => $data['item_type'],
            ]);
        }, 3);
    }
}

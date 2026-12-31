<?php

namespace App\Http\Controllers\Employe;

use App\Http\Controllers\Controller;
use App\Models\Accessories;
use App\Models\AccessoriesIn;
use App\Models\Category;
use App\Models\IntegrationAccessoryMapping;
use App\Models\IntegrationItemMapping;
use App\Models\IntegrationPartner;
use App\Models\IntegrationNotificationRead;
use App\Models\IntegrationTransfer;
use App\Models\Item;
use App\Models\ItemIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IntegrationTransferController extends Controller
{
    public function outgoing()
    {
        $transfers = IntegrationTransfer::outgoing()->with('lines')->latest()->get();
        $partners = IntegrationPartner::query()->get()->keyBy('system_code');
        return view('employe.integration.outgoing', compact('transfers', 'partners'));
    }

    public function incoming()
    {
        $transfers = IntegrationTransfer::incoming()->with('lines')->latest()->get();
        $partners = IntegrationPartner::query()->get()->keyBy('system_code');
        return view('employe.integration.incoming', compact('transfers', 'partners'));
    }

    public function history()
    {
        $transfers = IntegrationTransfer::with('lines')
            ->whereIn('status', ['received', 'return_accepted', 'returned', 'rejected', 'cancelled'])
            ->latest()->get();
        $partners = IntegrationPartner::query()->get()->keyBy('system_code');
        return view('employe.integration.history', compact('transfers', 'partners'));
    }

    public function create(Request $request)
    {
        $partners = IntegrationPartner::query()->where('is_active', true)
            ->whereIn('system_code', ['penjualan', 'rentaldhyas', 'rentaladhijasa'])
            ->orderBy('name')->get();
        if (!$partners->contains('system_code', 'penjualan') && config('services.stock_integration.penjualan_url')) {
            $partners->push(new IntegrationPartner(['system_code' => 'penjualan', 'name' => 'PenjualanApp']));
        }
        $selectedTarget = (string) old('target_system', $request->query('target_system', 'penjualan'));
        $catalog = ['accessories' => [], 'items' => [], 'divisions' => []];
        $catalogError = null;
        $connection = $this->partnerConnection($selectedTarget);

        if (!$partners->contains('system_code', $selectedTarget) && !($selectedTarget === 'penjualan' && $connection['base_url'] !== '')) {
            $catalogError = 'Aplikasi tujuan belum terdaftar atau belum aktif pada konfigurasi Super Admin.';
        } elseif ($connection['base_url'] === '' || $connection['api_key'] === '') {
            $catalogError = 'URL API atau API Key aplikasi tujuan belum dikonfigurasi.';
        } else {
            try {
                $response = Http::acceptJson()->withHeaders(['X-Integration-Key' => $connection['api_key']])
                    ->timeout(15)->get($connection['base_url'].'/api/integration/v1/catalog');
                // Partner rental dapat mengidentifikasi dirinya dengan kode sistem spesifik
                // (mis. rentaldhyas/rentaldnd) atau identitas kompatibilitas "rental".
                $remoteSystem = (string) $response->json('system', '');
                $validSystems = $selectedTarget === 'penjualan'
                    ? ['penjualan']
                    : ['rental', $selectedTarget];

                if ($response->successful() && in_array($remoteSystem, $validSystems, true)) {
                    $catalog['accessories'] = $response->json('accessories', []);
                    $catalog['items'] = $response->json('items', []);
                    $catalog['divisions'] = $response->json('divisions', []);
                    $partner = IntegrationPartner::where('system_code', $selectedTarget)->where('is_active', true)->first();
                    if ($partner && !$partner->allows('provide_accessories')) $catalog['accessories'] = [];
                    if ($partner && !$partner->allows('provide_items')) $catalog['items'] = [];
                    if ($selectedTarget !== 'penjualan' && $catalog['accessories']) {
                        $this->syncPartnerAccessoryMappings($selectedTarget, $catalog['accessories']);
                    }
                } else {
                    $catalogError = 'Katalog '.$selectedTarget.' tidak dapat dimuat (HTTP '.$response->status().').';
                }
            } catch (\Throwable $exception) {
                report($exception);
                $catalogError = 'Aplikasi tujuan tidak dapat dihubungi. Periksa URL dan API Key integrasi.';
            }
        }

        $selectedDivisionId = (string) old('division_id', $request->query('division_id', ''));
        if ($selectedTarget !== 'penjualan') $selectedDivisionId = '';

        return view('employe.integration.create', compact('catalog', 'catalogError', 'selectedDivisionId', 'partners', 'selectedTarget'));
    }

    public function store(Request $request)
    {
        $allowedTargets = IntegrationPartner::query()->where('is_active', true)
            ->whereIn('system_code', ['penjualan', 'rentaldhyas', 'rentaladhijasa'])->pluck('system_code')->all();
        if (!in_array('penjualan', $allowedTargets, true) && config('services.stock_integration.penjualan_url')) $allowedTargets[] = 'penjualan';

        $validated = $request->validate([
            'target_system' => ['required', Rule::in($allowedTargets)],
            'division_id' => ['nullable', 'integer', 'min:1', Rule::requiredIf(fn () => $request->input('target_system') === 'penjualan')],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.item_type' => ['required', Rule::in(['accessory', 'item'])],
            'lines.*.remote_item_id' => ['required', 'integer', 'min:1'],
            'lines.*.integration_uuid' => ['nullable', 'uuid'],
            'lines.*.name' => ['required', 'string', 'max:255'],
            'lines.*.category_name' => ['nullable', 'string', 'max:255'],
            'lines.*.serial_number' => ['nullable', 'string', 'max:120'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $targetSystem = $validated['target_system'];
        $configuredPartner = IntegrationPartner::where('system_code', $targetSystem)->where('is_active', true)->first();
        $mappedLines = [];
        $itemSerials = [];
        foreach ($validated['lines'] as $index => $line) {
            if ($configuredPartner) {
                $permission = $line['item_type'] === 'accessory' ? 'provide_accessories' : 'provide_items';
                abort_unless($configuredPartner->allows($permission), 403, 'Partner belum diberi izin menyediakan jenis barang ini.');
            }
            if ($line['item_type'] === 'item') {
                if (empty($line['serial_number']) || (int) $line['quantity'] !== 1) {
                    return back()->withInput()->withErrors(['lines' => 'Setiap Item wajib memiliki nomor seri dan diajukan satu unit per nomor seri.']);
                }
                if (in_array($line['serial_number'], $itemSerials, true)) {
                    return back()->withInput()->withErrors(['lines' => 'Nomor seri Item tidak boleh duplikat.']);
                }
                $itemSerials[] = $line['serial_number'];
                $line['item_id'] = null;
                $line['accessories_id'] = null;
            } else {
                $mapping = IntegrationAccessoryMapping::where('integration_uuid', $line['integration_uuid'])
                    ->where('remote_system', $targetSystem)
                    ->where('remote_accessories_id', $line['remote_item_id'])->first();

                if (!$mapping || !Accessories::whereKey($mapping->accessories_id)->exists()) {
                    return back()->withInput()->withErrors(['lines' => 'Mapping Accessories untuk '.$targetSystem.' tidak ditemukan pada baris '.($index + 1).'.']);
                }
                $line['accessories_id'] = $mapping->accessories_id;
                $line['item_id'] = null;
            }
            $mappedLines[] = $line;
        }

        $transfer = DB::transaction(function () use ($validated, $mappedLines, $targetSystem) {
            $transfer = IntegrationTransfer::create([
                'direction' => 'outgoing',
                'requester_system' => 'rentaldnd',
                'provider_system' => $targetSystem,
                'status' => 'sync_pending',
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'requested_by' => auth()->id(),
                'metadata' => array_filter([
                    'provider_division_id' => $targetSystem === 'penjualan' ? (int) $validated['division_id'] : null,
                    'legacy_penjualan_division_id' => $targetSystem === 'penjualan' ? (int) $validated['division_id'] : null,
                ], fn ($value) => $value !== null),
            ]);

            foreach ($mappedLines as $line) {
                $transfer->lines()->create([
                    'item_type' => $line['item_type'],
                    'remote_item_id' => $line['remote_item_id'],
                    'accessories_id' => $line['accessories_id'],
                    'item_id' => $line['item_id'],
                    'integration_uuid' => $line['integration_uuid'] ?? null,
                    'name' => $line['name'],
                    'serial_number' => $line['serial_number'] ?? null,
                    'quantity' => $line['quantity'],
                    'metadata' => $line['item_type'] === 'item' ? ['category_name' => $line['category_name'] ?? null] : null,
                ]);
            }
            return $transfer->load('lines');
        });

        $this->sendTransferRequest($transfer);
        $transfer->refresh();
        if (data_get($transfer->metadata, 'sync_error')) {
            return redirect()->route('employe.integration.outgoing')
                ->with('warning', 'Permintaan tersimpan, tetapi belum berhasil dikirim. Periksa pesan sinkronisasi lalu coba ulang.');
        }

        return redirect()->route('employe.integration.outgoing')
            ->with('success', 'Permintaan berhasil dikirim ke '.$targetSystem.'.');
    }

    public function retrySync(IntegrationTransfer $transfer)
    {
        $canRetry = $transfer->direction === 'incoming'
            ? auth()->user()->hasRole('employe')
            : ((int) $transfer->requested_by === (int) auth()->id() || auth()->user()->hasRole('employe'));
        abort_unless($canRetry, 403);

        if ($transfer->direction === 'outgoing' && in_array($transfer->status, ['sync_pending', 'pending'], true)
            && data_get($transfer->metadata, 'sync_error')) {
            $this->sendTransferRequest($transfer->load('lines'));
        } else {
            $this->syncProviderStatus($transfer, $transfer->status);
        }

        return back()->with('success', 'Percobaan sinkronisasi ulang selesai. Periksa status dan pesan error.');
    }

    public function approve(IntegrationTransfer $transfer)
    {
        abort_unless($transfer->direction === 'incoming', 404);

        DB::transaction(function () use ($transfer) {
            $locked = IntegrationTransfer::with('lines')->whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'pending', 409, 'Permintaan sudah diproses.');
            abort_if($locked->stock_moved_at, 409, 'Stok transfer sudah pernah diproses.');

            foreach ($locked->lines as $line) {
                if ($line->item_type === 'accessory') {
                    $accessory = Accessories::whereKey($line->accessories_id)->lockForUpdate()->firstOrFail();
                    if ((int) $accessory->stok < (int) $line->quantity) {
                        throw new \RuntimeException('Stok '.$accessory->name.' tidak mencukupi.');
                    }
                    $accessory->decrement('stok', (int) $line->quantity);
                    $accessory->decrement('stok_all', (int) $line->quantity);
                } else {
                    $item = Item::whereKey($line->item_id)->lockForUpdate()->firstOrFail();
                    if ($item->is_external || (int) $item->status !== 0) {
                        throw new \RuntimeException('Item '.$line->serial_number.' sedang tidak tersedia.');
                    }
                    $item->update(['is_external' => true]);
                }
            }

            $locked->update([
                'status' => 'shipped',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'shipped_at' => now(),
                'stock_moved_at' => now(),
            ]);
        }, 3);

        $this->syncProviderStatus($transfer->fresh(), 'shipped');
        return back()->with('success', 'Permintaan disetujui. Barang langsung diproses dan stok RentalDND diperbarui.');
    }

    public function reject(Request $request, IntegrationTransfer $transfer)
    {
        abort_unless($transfer->direction === 'incoming', 404);
        $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($transfer, $request) {
            $locked = IntegrationTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'pending', 409, 'Permintaan sudah diproses.');
            $metadata = $locked->metadata ?? [];
            $metadata['rejection_reason'] = $request->reason;
            $locked->update(['status' => 'rejected', 'metadata' => $metadata]);
        }, 3);

        $this->syncProviderStatus($transfer->fresh(), 'rejected');
        return back()->with('success', 'Permintaan ditolak.');
    }

    public function receive(IntegrationTransfer $transfer)
    {
        abort_unless($transfer->direction === 'outgoing', 404);

        DB::transaction(function () use ($transfer) {
            $locked = IntegrationTransfer::with('lines')->whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'shipped', 409, 'Barang belum dikirim '.$this->partnerName($locked->requester_system).'.');
            abort_if($locked->stock_moved_at, 409, 'Penerimaan stok sudah pernah diproses.');

            $historyDescription = 'Barang masuk dari '.$this->partnerName($locked->requester_system).'. Transfer: '.$locked->transfer_uuid;
            if ($locked->reference) {
                $historyDescription .= ' | Referensi: '.$locked->reference;
            }
            if ($locked->notes) {
                $historyDescription .= ' | Catatan: '.$locked->notes;
            }

            foreach ($locked->lines as $line) {
                if ($line->item_type === 'accessory') {
                    $accessory = Accessories::whereKey($line->accessories_id)->lockForUpdate()->firstOrFail();
                    $accessory->increment('stok', (int) $line->quantity);
                    $accessory->increment('stok_all', (int) $line->quantity);

                    // Catat setiap penerimaan ke tabel riwayat Accessories.
                    AccessoriesIn::create([
                        'accessories_id' => $accessory->id,
                        'qty' => (int) $line->quantity,
                        'description' => $historyDescription,
                    ]);
                } else {
                    $serial = trim((string) $line->serial_number);
                    abort_if($serial === '', 422, 'Nomor seri Item tidak tersedia pada transfer.');

                    $item = Item::withTrashed()->where('no_seri', $serial)->lockForUpdate()->first();
                    if ($item) {
                        abort_unless((bool) $item->is_external, 409, 'Nomor seri '.$serial.' sudah terdaftar sebagai stok internal RentalDND.');

                        if (method_exists($item, 'trashed') && $item->trashed()) {
                            $item->restore();
                        }
                        $item->update([
                            'name' => $item->name ?: $line->name,
                            'is_external' => false,
                        ]);
                    } else {
                        $categoryName = trim((string) data_get($line->metadata, 'category_name'));
                        if ($categoryName === '') {
                            $categoryName = 'Item Integrasi';
                        }
                        $category = Category::firstOrCreate(['name' => $categoryName]);

                        $item = Item::create([
                            'cat_id' => $category->id,
                            'name' => $line->name,
                            'no_seri' => $serial,
                            'status' => 0,
                            'is_external' => false,
                        ]);
                    }

                    $line->update(['item_id' => $item->id]);

                    // Catat Item yang diterima, termasuk Item yang sebelumnya sudah ada.
                    ItemIn::create([
                        'item_id' => $item->id,
                        'description' => $historyDescription.' | Nomor seri: '.$serial,
                    ]);
                }
            }

            $locked->update([
                'status' => 'received',
                'received_by' => auth()->id(),
                'received_at' => now(),
                'stock_moved_at' => now(),
            ]);
        }, 3);

        $this->syncProviderStatus($transfer->fresh(), 'received');
        return back()->with('success', 'Penerimaan dikonfirmasi dan stok RentalDND diperbarui.');
    }

    public function returnTransfer(IntegrationTransfer $transfer)
    {
        abort_unless($transfer->direction === 'outgoing', 404);

        DB::transaction(function () use ($transfer) {
            $locked = IntegrationTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'received', 409, 'Transfer belum diterima.');
            abort_if(data_get($locked->metadata, 'status_sync_error'), 409, 'Status penerimaan belum tersinkron ke '.$this->partnerName($locked->provider_system).'. Sinkronkan ulang sebelum mengajukan retur.');
            abort_if($locked->stock_returned_at, 409, 'Retur sudah pernah diselesaikan.');
            $locked->update([
                'status' => 'return_requested',
                'metadata' => array_merge($locked->metadata ?? [], [
                    'return_requested_by' => auth()->id(),
                    'return_requested_at' => now()->toISOString(),
                ]),
            ]);
        }, 3);

        $this->syncProviderStatus($transfer->fresh(), 'return_requested');
        return back()->with('success', 'Permintaan retur dikirim. Stok belum diubah sampai '.$this->partnerName($transfer->provider_system).' mengonfirmasi penerimaan retur.');
    }

    public function confirmReturn(IntegrationTransfer $transfer)
    {
        abort_unless($transfer->direction === 'incoming', 404);

        DB::transaction(function () use ($transfer) {
            $locked = IntegrationTransfer::with('lines')->whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'return_requested', 409, 'Tidak ada permintaan retur yang menunggu konfirmasi.');
            abort_if($locked->stock_returned_at, 409, 'Retur sudah pernah diproses.');

            foreach ($locked->lines as $line) {
                if ($line->item_type === 'accessory') {
                    $accessory = Accessories::whereKey($line->accessories_id)->lockForUpdate()->firstOrFail();

                    $accessory->increment('stok_all', (int) $line->quantity);
                } else {
                    $item = Item::whereKey($line->item_id)->lockForUpdate()->firstOrFail();
                    $item->update(['is_external' => false]);
                }
            }

            $locked->update([
                'status' => 'return_accepted',
                'returned_at' => now(),
                'stock_returned_at' => now(),
                'metadata' => array_merge($locked->metadata ?? [], [
                    'return_confirmed_by' => auth()->id(),
                    'return_confirmed_at' => now()->toISOString(),
                ]),
            ]);
        }, 3);

        $this->syncProviderStatus($transfer->fresh(), 'return_accepted');
        return back()->with('success', 'Retur dikonfirmasi. Stok RentalDND telah dipulihkan dan konfirmasi dikirim ke '.$this->partnerName($transfer->requester_system).'.');
    }

    private function syncProviderStatus(IntegrationTransfer $transfer, string $status): void
    {
        $remoteSystem = $transfer->direction === 'outgoing'
            ? (string) $transfer->provider_system
            : (string) $transfer->requester_system;
        $connection = $this->partnerConnection($remoteSystem);

        if ($connection['base_url'] === '' || $connection['api_key'] === '') {
            $this->mergeMetadata($transfer, ['status_sync_error' => 'URL API atau API Key partner '.$remoteSystem.' belum dikonfigurasi.']);
            return;
        }

        try {
            $response = Http::acceptJson()->withHeaders(['X-Integration-Key' => $connection['api_key']])
                ->timeout(20)->patch($connection['base_url'].'/api/integration/v1/transfers/'.$transfer->transfer_uuid.'/status', ['status' => $status]);

            if (!$response->successful()) {
                $this->mergeMetadata($transfer, ['status_sync_error' => 'HTTP '.$response->status().': '.substr($response->body(), 0, 500)]);
            } else {
                $this->mergeMetadata($transfer, ['status_sync_error' => null, 'last_status_sync' => now()->toISOString()]);
            }
        } catch (\Throwable $exception) {
            report($exception);
            $this->mergeMetadata($transfer, ['status_sync_error' => 'Status belum tersinkron ke partner '.$remoteSystem.'.']);
        }
    }

    private function sendTransferRequest(IntegrationTransfer $transfer): void
    {
        $connection = $this->partnerConnection($transfer->provider_system);
        if ($connection['base_url'] === '' || $connection['api_key'] === '') {
            $this->mergeMetadata($transfer, ['sync_error' => 'URL API atau API Key partner '.$transfer->provider_system.' belum dikonfigurasi.']);
            return;
        }

        try {
            $payload = [
                'transfer_uuid' => $transfer->transfer_uuid,
                'requester_system' => 'rentaldnd',
                'provider_system' => $transfer->provider_system === 'penjualan' ? 'penjualan' : 'rental',
                'reference' => $transfer->reference,
                'notes' => $transfer->notes,
                'lines' => $transfer->lines->map(fn ($line) => [
                    'item_type' => $line->item_type,
                    'remote_item_id' => $line->remote_item_id,
                    'integration_uuid' => $line->integration_uuid,
                    'name' => $line->name,
                    'serial_number' => $line->serial_number,
                    'category_name' => data_get($line->metadata, 'category_name'),
                    'quantity' => $line->quantity,
                ])->values()->all(),
            ];
            if ($transfer->provider_system === 'penjualan') {
                $payload['source_division_id'] = (int) data_get($transfer->metadata, 'provider_division_id');
            }

            $response = Http::acceptJson()->withHeaders(['X-Integration-Key' => $connection['api_key']])
                ->timeout(20)->post($connection['base_url'].'/api/integration/v1/transfers', $payload);

            if (!$response->successful()) {
                $this->mergeMetadata($transfer, ['sync_error' => 'HTTP '.$response->status().': '.substr($response->body(), 0, 500)]);
                return;
            }

            $this->mergeMetadata($transfer, ['last_sync' => now()->toISOString(), 'sync_error' => null]);
            $transfer->update(['status' => 'pending']);
        } catch (\Throwable $exception) {
            report($exception);
            $this->mergeMetadata($transfer, ['sync_error' => 'Aplikasi tujuan '.$transfer->provider_system.' tidak dapat dihubungi.']);
        }
    }

    /**
     * Sinkronkan identitas Accessories dari katalog partner ke mapping lokal.
     * Jika nama belum ada di katalog lokal, buat master Accessories dengan stok 0;
     * stok baru bertambah setelah transfer benar-benar diterima.
     */
    private function syncPartnerAccessoryMappings(string $remoteSystem, array $remoteAccessories): void
    {
        $mappingsToSync = collect();

        DB::transaction(function () use ($remoteSystem, $remoteAccessories, $mappingsToSync) {
            foreach ($remoteAccessories as $remoteAccessory) {
                $remoteId = (int) ($remoteAccessory['remote_item_id'] ?? 0);
                $integrationUuid = (string) ($remoteAccessory['integration_uuid'] ?? '');
                $name = trim((string) ($remoteAccessory['name'] ?? ''));

                if ($remoteId < 1 || !Str::isUuid($integrationUuid) || $name === '') {
                    continue;
                }

                $mapping = IntegrationAccessoryMapping::query()
                    ->where('remote_system', $remoteSystem)
                    ->where(function ($query) use ($remoteId, $integrationUuid) {
                        $query->where('remote_accessories_id', $remoteId)
                            ->orWhere('integration_uuid', $integrationUuid);
                    })
                    ->first();

                if ($mapping) {
                    // integration_uuid bersifat unik secara global. Jangan menimpa UUID
                    // yang sudah dipakai mapping partner lain (mis. PenjualanApp).
                    $uuidAlreadyUsed = IntegrationAccessoryMapping::query()
                        ->where('integration_uuid', $integrationUuid)
                        ->where('id', '!=', $mapping->id)
                        ->exists();

                    $updates = [
                        'remote_accessories_id' => $remoteId,
                    ];

                    if (!$uuidAlreadyUsed) {
                        $updates['integration_uuid'] = $integrationUuid;
                    }

                    $mapping->update($updates);
                    continue;
                }

                // Hindari duplicate-key jika UUID katalog sudah dimiliki partner lain.
                $uuidAlreadyUsed = IntegrationAccessoryMapping::query()
                    ->where('integration_uuid', $integrationUuid)
                    ->exists();

                if ($uuidAlreadyUsed) {
                    report(new \RuntimeException(
                        "Accessory integration UUID {$integrationUuid} is already assigned to another partner mapping; {$remoteSystem} mapping was not created."
                    ));
                    continue;
                }

                $localAccessory = Accessories::query()
                    ->where('name', $name)
                    ->whereNotIn('id', IntegrationAccessoryMapping::query()
                        ->select('accessories_id')
                        ->where('remote_system', $remoteSystem))
                    ->orderBy('id')
                    ->first();

                if (!$localAccessory) {
                    $localAccessory = Accessories::create([
                        'name' => $name,
                        'stok' => 0,
                    ]);
                }

                IntegrationAccessoryMapping::create([
                    'integration_uuid' => $integrationUuid,
                    'remote_system' => $remoteSystem,
                    'accessories_id' => $localAccessory->id,
                    'remote_accessories_id' => $remoteId,
                ]);

                $mappingsToSync->push([
                    'item_type' => 'accessory',
                    'integration_uuid' => $integrationUuid,
                    'local_item_id' => $remoteId,
                    'remote_item_id' => $localAccessory->id,
                ]);
            }
        }, 3);

        // Panggil API partner setelah transaksi lokal selesai agar tidak menahan lock DB.
        foreach ($mappingsToSync as $mapping) {
            $syncError = $this->syncToPartner($mapping, $remoteSystem);

            if ($syncError) {
                report(new \RuntimeException($syncError));
            }
        }
    }

    private function partnerConnection(string $systemCode): array
    {
        $partner = IntegrationPartner::query()->where('system_code', $systemCode)->where('is_active', true)->first();
        if ($partner) {
            return [
                'base_url' => rtrim((string) $partner->base_url, '/'),
                'api_key' => (string) $partner->remote_api_key,
            ];
        }

        if ($systemCode === 'penjualan') {
            return [
                'base_url' => rtrim((string) config('services.stock_integration.penjualan_url'), '/'),
                'api_key' => (string) config('services.stock_integration.shared_secret'),
            ];
        }

        return ['base_url' => '', 'api_key' => ''];
    }

    private function partnerName(string $systemCode): string
    {
        $configuredName = IntegrationPartner::where('system_code', $systemCode)->value('name');
        if ($configuredName) {
            return $configuredName;
        }

        return match ($systemCode) {
            'penjualan' => 'PenjualanApp',
            'rentaldnd' => 'RentalDND',
            'rentaldhyas' => 'RentalDhyas',
            'rentaladhijasa' => 'RentalAdhijasa',
                        default => $systemCode,
        };
    }

    private function mergeMetadata(IntegrationTransfer $transfer, array $values): void
    {
        $transfer->update(['metadata' => array_merge($transfer->metadata ?? [], $values)]);
    }

    public function notificationFeed()
    {
        abort_unless(auth()->user()->hasRole('employe'), 403);

        $userId = auth()->id();
        $incoming = IntegrationTransfer::incoming()
            ->withCount('lines')
            ->whereIn('status', ['pending', 'return_requested'])
            ->latest()
            ->take(6)
            ->get();

        $outgoing = IntegrationTransfer::outgoing()
            ->withCount('lines')
            ->where('requested_by', $userId)
            ->whereIn('status', ['shipped', 'rejected'])
            ->latest('updated_at')
            ->take(6)
            ->get();

        $notifications = collect();

        foreach ($incoming as $transfer) {
            $type = $transfer->status === 'return_requested' ? 'return' : 'request';
            $read = IntegrationNotificationRead::query()
                ->where('user_id', $userId)
                ->where('transfer_id', $transfer->id)
                ->where('notification_type', $type)
                ->exists();

            $notifications->push([
                'title' => $type === 'return'
                    ? 'Permintaan retur dari '.$this->partnerName($transfer->requester_system)
                    : 'Permintaan stok baru dari '.$this->partnerName($transfer->requester_system),
                'description' => ($transfer->reference ?: 'Transfer #'.$transfer->id).' · '.$transfer->lines_count.' jenis barang',
                'url' => route('employe.integration.incoming'),
                'read' => $read,
                'sort_at' => optional($transfer->updated_at)->timestamp ?? 0,
            ]);
        }

        foreach ($outgoing as $transfer) {
            $read = IntegrationNotificationRead::query()
                ->where('user_id', $userId)
                ->where('transfer_id', $transfer->id)
                ->where('notification_type', 'outgoing_status')
                ->exists();

            $notifications->push([
                'title' => $transfer->status === 'shipped'
                    ? 'Permintaan barang disetujui'
                    : 'Permintaan barang ditolak',
                'description' => ($transfer->reference ?: 'Transfer #'.$transfer->id).' · '.$transfer->lines_count.' jenis barang',
                'url' => route('employe.integration.outgoing'),
                'read' => $read,
                'sort_at' => optional($transfer->updated_at)->timestamp ?? 0,
            ]);
        }

        $notifications = $notifications->sortByDesc('sort_at')->take(8)->values();

        $incomingUnreadCount = IntegrationTransfer::incoming()
            ->whereIn('status', ['pending', 'return_requested'])
            ->whereRaw("NOT EXISTS (SELECT 1 FROM integration_notification_reads r WHERE r.user_id = ? AND r.transfer_id = integration_transfers.id AND r.notification_type = CASE WHEN integration_transfers.status = 'return_requested' THEN 'return' ELSE 'request' END)", [$userId])
            ->count();

        $outgoingUnreadCount = IntegrationTransfer::outgoing()
            ->where('requested_by', $userId)
            ->whereIn('status', ['shipped', 'rejected'])
            ->whereRaw("NOT EXISTS (SELECT 1 FROM integration_notification_reads r WHERE r.user_id = ? AND r.transfer_id = integration_transfers.id AND r.notification_type = 'outgoing_status')", [$userId])
            ->count();

        return response()->json([
            'unread_count' => $incomingUnreadCount + $outgoingUnreadCount,
            'notifications' => $notifications->map(fn ($notification) => collect($notification)->except('sort_at')->all())->all(),
        ]);
    }

    public function markNotificationsRead()
    {
        abort_unless(auth()->user()->hasRole('employe'), 403);

        $transfers = IntegrationTransfer::incoming()
            ->whereIn('status', ['pending', 'return_requested'])
            ->get(['id', 'status']);

        $outgoingTransfers = IntegrationTransfer::outgoing()
            ->where('requested_by', auth()->id())
            ->whereIn('status', ['shipped', 'rejected'])
            ->get(['id']);

        $now = now();
        foreach ($transfers as $transfer) {
            \App\Models\IntegrationNotificationRead::query()->updateOrCreate(
                [
                    'user_id' => auth()->id(),
                    'transfer_id' => $transfer->id,
                    'notification_type' => $transfer->status === 'return_requested' ? 'return' : 'request',
                ],
                ['read_at' => $now]
            );
        }

        foreach ($outgoingTransfers as $transfer) {
            \App\Models\IntegrationNotificationRead::query()->updateOrCreate(
                [
                    'user_id' => auth()->id(),
                    'transfer_id' => $transfer->id,
                    'notification_type' => 'outgoing_status',
                ],
                ['read_at' => $now]
            );
        }

        return response()->json(['success' => true]);
    }

}

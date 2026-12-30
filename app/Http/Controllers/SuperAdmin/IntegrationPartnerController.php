<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\IntegrationPartner;
use App\Models\CentralIntegrationCache;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class IntegrationPartnerController extends Controller
{
    private const SYSTEMS = [
        'penjualan' => 'PenjualanApp',
        'rentaldhyas' => 'RentalDhyas',
        'rentaladhijasa' => 'RentalAdhijasa',
    ];

    public function index()
    {
        return view('superadmin.integrations.index', [
            'partners' => IntegrationPartner::orderBy('name')->get(),
            'centralIntegrationCache' => CentralIntegrationCache::where('system_code', config('services.central_hub.system_code'))->first(),
            'systems' => self::SYSTEMS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'system_code' => ['required', 'string', Rule::in(array_keys(self::SYSTEMS)), 'unique:integration_partners,system_code'],
            'base_url' => ['nullable', 'url', 'max:500'],
            'remote_api_key' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'can_request_accessories' => ['nullable', 'boolean'],
            'can_request_items' => ['nullable', 'boolean'],
            'can_provide_accessories' => ['nullable', 'boolean'],
            'can_provide_items' => ['nullable', 'boolean'],
        ]);

        $plainKey = 'dnd_' . Str::random(64);
        $partner = IntegrationPartner::create([
            'system_code' => $data['system_code'],
            'name' => self::SYSTEMS[$data['system_code']],
            'base_url' => isset($data['base_url']) ? rtrim($data['base_url'], '/') : null,
            'api_key' => $plainKey,
            'remote_api_key' => $data['remote_api_key'] ?? null,
            'api_key_hash' => hash('sha256', $plainKey),
            'is_active' => (bool) ($data['is_active'] ?? false),
            'permissions' => $this->permissions($data),
        ]);

        return redirect()->route('superadmin.integrations.index')
            ->with('new_integration_key', $plainKey)
            ->with('success', $partner->name . ' berhasil didaftarkan. Simpan API Key yang ditampilkan karena hanya ditampilkan saat dibuat.');
    }

    public function update(Request $request, IntegrationPartner $integration)
    {
        $data = $request->validate([
            'base_url' => ['nullable', 'url', 'max:500'],
            'remote_api_key' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'can_request_accessories' => ['nullable', 'boolean'],
            'can_request_items' => ['nullable', 'boolean'],
            'can_provide_accessories' => ['nullable', 'boolean'],
            'can_provide_items' => ['nullable', 'boolean'],
        ]);

        $changes = [
            'base_url' => isset($data['base_url']) ? rtrim($data['base_url'], '/') : null,
            'is_active' => (bool) ($data['is_active'] ?? false),
            'permissions' => $this->permissions($data),
        ];
        if (!empty($data['remote_api_key'])) {
            $changes['remote_api_key'] = $data['remote_api_key'];
        }
        $integration->update($changes);

        return back()->with('success', 'Pengaturan koneksi ' . $integration->name . ' diperbarui.');
    }

    public function regenerateKey(IntegrationPartner $integration)
    {
        $plainKey = 'dnd_' . Str::random(64);
        $integration->update([
            'api_key' => $plainKey,
            'api_key_hash' => hash('sha256', $plainKey),
        ]);

        return back()->with('new_integration_key', $plainKey)
            ->with('success', 'API Key baru berhasil dibuat. API Key lama langsung tidak berlaku.');
    }

    public function testConnection(IntegrationPartner $integration)
    {
        abort_unless($integration->is_active, 409, 'Aktifkan koneksi sebelum melakukan pengujian.');
        abort_if(blank($integration->base_url) || blank($integration->remote_api_key), 422, 'Base URL dan API Key aplikasi tujuan wajib diisi.');

        try {
            $response = Http::acceptJson()
                ->withHeaders(['X-Integration-Key' => $integration->remote_api_key])
                ->timeout(12)
                ->get(rtrim($integration->base_url, '/').'/api/integration/v1/catalog');

            if (!$response->successful()) {
                return back()->with('error', 'Koneksi gagal. Aplikasi tujuan merespons HTTP '.$response->status().'.');
            }

            $expectedSystem = $integration->system_code === 'penjualan' ? 'penjualan' : 'rental';
            if ($response->json('system') !== $expectedSystem) {
                return back()->with('error', 'Koneksi merespons, tetapi identitas API tidak sesuai dengan jenis aplikasi tujuan.');
            }

            $integration->update(['last_connected_at' => now()]);

            return back()->with('success', 'Koneksi ke '.$integration->name.' berhasil. API katalog kompatibel.');
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('error', 'Koneksi gagal. Periksa Base URL, API Key, dan ketersediaan server tujuan.');
        }
    }

    private function permissions(array $data): array
    {
        return [
            'request_accessories' => (bool) ($data['can_request_accessories'] ?? false),
            'request_items' => (bool) ($data['can_request_items'] ?? false),
            'provide_accessories' => (bool) ($data['can_provide_accessories'] ?? false),
            'provide_items' => (bool) ($data['can_provide_items'] ?? false),
        ];
    }
}
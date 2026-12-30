@extends('layouts.master')

@section('title', 'Integrasi Antar Aplikasi')
@section('breadcrumb', 'Integrasi Antar Aplikasi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">Integrasi Antar Aplikasi</h3>
        <p class="text-muted mb-0">Kelola aplikasi yang boleh bertukar katalog dan transaksi dengan RentalDND.</p>
    </div>
</div>

@if(isset($centralIntegrationCache))
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="mb-1">Status Central Integration Hub</h5>
                    <small class="text-muted">Sumber konfigurasi: PenjualanApp · Sistem: {{ config('services.central_hub.system_code') }}</small>
                </div>
                <span class="badge {{ $centralIntegrationCache->status === 'applied' ? 'text-bg-success' : ($centralIntegrationCache->status === 'hub_inactive' ? 'text-bg-danger' : 'text-bg-secondary') }}">{{ strtoupper(str_replace('_', ' ', $centralIntegrationCache->status)) }}</span>
            </div>
            <div class="row g-3">
                <div class="col-md-3"><small class="text-muted d-block">Versi konfigurasi</small><strong>v{{ $centralIntegrationCache->config_version }}</strong></div>
                <div class="col-md-3"><small class="text-muted d-block">Mode pusat</small><strong>{{ $centralIntegrationCache->management_enabled ? 'Aktif' : 'Belum diaktifkan' }}</strong></div>
                <div class="col-md-3"><small class="text-muted d-block">Terakhir ditarik</small><strong>{{ $centralIntegrationCache->pulled_at?->format('d/m/Y H:i:s') ?? 'Belum pernah' }}</strong></div>
                <div class="col-md-3"><small class="text-muted d-block">Status Hub</small><strong>{{ $centralIntegrationCache->hub_active ? 'Aktif' : 'Nonaktif' }}</strong></div>
            </div>
            @if($centralIntegrationCache->last_error)
                <div class="alert alert-warning mt-3 mb-0 small">Pull terakhir mengalami kendala: {{ $centralIntegrationCache->last_error }}. Konfigurasi lokal sebelumnya tetap dipertahankan.</div>
            @endif
            @if($centralIntegrationCache->management_enabled)
                <hr>
                <h6>Koneksi yang diterima dari PenjualanApp</h6>
                @php($centralConnections = data_get($centralIntegrationCache->configuration, 'connections', []))
                @forelse($centralConnections as $centralConnection)
                    <div class="d-flex flex-wrap justify-content-between align-items-center border rounded p-2 mb-2 gap-2">
                        <div>
                            <strong>{{ $centralConnection['target_system'] ?? 'Unknown' }}</strong>
                            <div class="small text-muted">Versi koneksi v{{ $centralConnection['config_version'] ?? 0 }}</div>
                        </div>
                        <span class="badge {{ !empty($centralConnection['active']) ? 'text-bg-success' : 'text-bg-secondary' }}">{{ !empty($centralConnection['active']) ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                @empty
                    <div class="text-muted small">Belum ada koneksi yang dipublikasikan untuk aplikasi ini.</div>
                @endforelse
                <div class="alert alert-info mt-3 mb-0 small">Pengaturan koneksi dikelola oleh Super Admin PenjualanApp. Halaman ini hanya menampilkan status dan konfigurasi yang diterima.</div>
            @endif
        </div>
    </div>
@endif

@if(!$centralIntegrationCache?->management_enabled)

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('new_integration_key'))
    <div class="alert alert-warning">
        <strong>API Key baru berhasil dibuat.</strong>
        <div class="input-group mt-2">
            <input id="newIntegrationKey" class="form-control font-monospace" readonly value="{{ session('new_integration_key') }}">
            <button class="btn btn-outline-dark" type="button" onclick="navigator.clipboard.writeText(document.getElementById('newIntegrationKey').value)">Salin</button>
        </div>
        <small>API Key tersimpan terenkripsi dan tetap dapat dilihat pada kartu aplikasi di bawah.</small>
    </div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h5 class="mb-3">Daftarkan aplikasi</h5>
        <form method="POST" action="{{ route('superadmin.integrations.store') }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label">Aplikasi</label>
                <select name="system_code" class="form-select" required>
                    <option value="">Pilih aplikasi</option>
                    @foreach($systems as $code => $name)
                        @if(!$partners->contains('system_code', $code))
                            <option value="{{ $code }}">{{ $name }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label">Base URL aplikasi</label>
                <input type="url" name="base_url" class="form-control" placeholder="https://penjualan.example.com">
            </div>
            <div class="col-12">
                <label class="form-label">API Key aplikasi tujuan</label>
                <input type="password" name="remote_api_key" class="form-control" autocomplete="new-password" placeholder="Masukkan API Key yang diterbitkan aplikasi tujuan">
                <small class="text-muted">Key ini digunakan RentalDND untuk membaca katalog dan menyinkronkan mapping ke aplikasi tujuan.</small>
            </div>
            <div class="col-12">
                <div class="row g-2">
                    @foreach(['can_request_accessories' => 'Boleh meminta Accessories', 'can_request_items' => 'Boleh meminta Item', 'can_provide_accessories' => 'Boleh menyediakan Accessories', 'can_provide_items' => 'Boleh menyediakan Item'] as $field => $label)
                        <div class="col-md-6 col-xl-3"><label class="form-check"><input class="form-check-input" type="checkbox" name="{{ $field }}" value="1"><span class="form-check-label">{{ $label }}</span></label></div>
                    @endforeach
                </div>
            </div>
            <div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1"><span class="form-check-label">Aktifkan koneksi setelah didaftarkan</span></label></div>
            <div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-circle me-1"></i>Daftarkan aplikasi</button></div>
        </form>
    </div>
</div>

<div class="row g-3">
@forelse($partners as $partner)
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">


                    <div><h5 class="mb-1">{{ $partner->name }}</h5><small class="text-muted">{{ $partner->system_code }}</small></div>
                    <span class="badge {{ $partner->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $partner->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-lg-6">
                        <label class="form-label fw-semibold">API Key RentalDND (untuk aplikasi partner)</label>
                        @if(filled($partner->api_key))
                            <div class="input-group">
                                <input id="localIntegrationKey{{ $partner->id }}" type="password" class="form-control font-monospace" value="{{ $partner->api_key }}" readonly autocomplete="off">
                                <button class="btn btn-outline-secondary" type="button" data-toggle-secret="localIntegrationKey{{ $partner->id }}">Lihat</button>
                                <button class="btn btn-outline-primary" type="button" data-copy-secret="localIntegrationKey{{ $partner->id }}">Salin</button>
                            </div>
                        @else
                            <div class="alert alert-warning py-2 mb-0 small">API Key belum tersimpan. Gunakan tombol Buat ulang API Key untuk menerbitkan key yang dapat dilihat kembali.</div>
                        @endif
                        <small class="text-muted">Key ini diterbitkan oleh RentalDND dan dipakai aplikasi partner untuk mengakses API RentalDND.</small>
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label fw-semibold">API Key aplikasi partner (untuk koneksi keluar)</label>
                        @if(filled($partner->remote_api_key))
                            <div class="input-group">
                                <input id="remoteIntegrationKey{{ $partner->id }}" type="password" class="form-control font-monospace" value="{{ $partner->remote_api_key }}" readonly autocomplete="off">
                                <button class="btn btn-outline-secondary" type="button" data-toggle-secret="remoteIntegrationKey{{ $partner->id }}">Lihat</button>
                                <button class="btn btn-outline-primary" type="button" data-copy-secret="remoteIntegrationKey{{ $partner->id }}">Salin</button>
                            </div>
                        @else
                            <div class="alert alert-warning py-2 mb-0 small">API Key aplikasi partner belum diatur.</div>
                        @endif
                        <small class="text-muted">Key terenkripsi dan digunakan RentalDND untuk mengakses API aplikasi partner.</small>
                    </div>
                </div>
                <form method="POST" action="{{ route('superadmin.integrations.update', $partner) }}" class="row g-3">
                    @csrf @method('PUT')
                    <div class="col-md-8"><label class="form-label">Base URL</label><input type="url" name="base_url" class="form-control" value="{{ $partner->base_url }}" placeholder="https://..."></div>
                    <div class="col-md-4 d-flex align-items-end"><label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($partner->is_active)><span class="form-check-label">Koneksi aktif</span></label></div>
                    <div class="col-12"><label class="form-label">Ganti API Key aplikasi tujuan <span class="text-muted">(kosongkan jika tidak berubah)</span></label><input type="password" name="remote_api_key" class="form-control" autocomplete="new-password" placeholder="API Key baru"><small class="text-muted">Disimpan terenkripsi.</small></div>
                    <div class="col-12"><strong class="small">Hak akses</strong></div>
                    @foreach(['request_accessories' => 'Boleh meminta Accessories', 'request_items' => 'Boleh meminta Item', 'provide_accessories' => 'Boleh menyediakan Accessories', 'provide_items' => 'Boleh menyediakan Item'] as $permission => $label)
                        <div class="col-md-6 col-xl-3"><label class="form-check"><input class="form-check-input" type="checkbox" name="can_{{ $permission }}" value="1" @checked(data_get($partner->permissions, $permission, false))><span class="form-check-label">{{ $label }}</span></label></div>
                    @endforeach
                    <div class="col-12 d-flex flex-wrap gap-2 align-items-center">
                        <button class="btn btn-primary btn-sm" type="submit">Simpan pengaturan</button>
                        <small class="text-muted">Terakhir terhubung: {{ $partner->last_connected_at?->format('d/m/Y H:i') ?? 'Belum ada koneksi terverifikasi' }}</small>
                    </div>
                </form>
                <hr>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <form method="POST" action="{{ route('superadmin.integrations.test', $partner) }}">
                        @csrf
                        <button class="btn btn-outline-success btn-sm" type="submit">Uji koneksi API</button>
                    </form>
                </div>
                <form method="POST" action="{{ route('superadmin.integrations.key', $partner) }}" onsubmit="return confirm('API Key lama akan langsung tidak berlaku. Lanjutkan?')">
                    @csrf
                    <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bi bi-key me-1"></i>Buat ulang API Key</button>
                </form>
            </div>
        </div>
    </div>
@empty
    <div class="col-12"><div class="card border-0"><div class="card-body text-center text-muted py-5">Belum ada aplikasi eksternal yang didaftarkan.</div></div></div>
@endforelse
</div>
<script>
document.addEventListener('click', async function (event) {
    const toggle = event.target.closest('[data-toggle-secret]');
    if (toggle) {
        const input = document.getElementById(toggle.dataset.toggleSecret);
        if (input) {
            input.type = input.type === 'password' ? 'text' : 'password';
            toggle.textContent = input.type === 'password' ? 'Lihat' : 'Sembunyikan';
        }
    }
    const copy = event.target.closest('[data-copy-secret]');
    if (copy) {
        const input = document.getElementById(copy.dataset.copySecret);
        if (!input) return;
        try {
            await navigator.clipboard.writeText(input.value);
            const label = copy.textContent;
            copy.textContent = 'Tersalin';
            setTimeout(() => copy.textContent = label, 1500);
        } catch (error) {
            input.type = 'text';
            input.select();
            document.execCommand('copy');
            input.type = 'password';
            copy.textContent = 'Tersalin';
        }
    }
});
</script>
@else
    <div class="alert alert-info">Pengelolaan koneksi lokal dinonaktifkan karena Central Integration Hub sedang menjadi sumber konfigurasi. Untuk perubahan, hubungi Super Admin PenjualanApp.</div>
@endif

@endsection
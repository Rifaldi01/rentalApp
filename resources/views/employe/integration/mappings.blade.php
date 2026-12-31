@extends('layouts.master')
@section('title', 'Pemetaan Barang Antar Aplikasi')
@section('content')
<style>
.mapping-page .mapping-hero{background:linear-gradient(120deg,#fff 0%,#f3f6ff 100%);border:1px solid #e7eaf4;border-radius:16px;padding:24px}
.mapping-page .mapping-panel{border:1px solid #e7eaf0;border-radius:14px;box-shadow:0 5px 18px rgba(30,35,80,.045);overflow:hidden}
.mapping-page .mapping-panel .card-header{background:#fff;border-bottom:1px solid #edf0f4;padding:17px 20px}
.mapping-page .mapping-panel .card-body{padding:22px}
.mapping-page .mapping-step{display:flex;gap:12px;align-items:flex-start}
.mapping-page .mapping-step-number{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;background:#eef0ff;color:#4b3b91;font-weight:700;flex:0 0 30px}
.mapping-page .mapping-help{background:#f5f6fb;border:1px solid #e8eaf4;border-radius:10px;padding:12px 14px}
.mapping-page .form-label{font-weight:600;color:#344054}
.mapping-page .table thead th{font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#667085;background:#f8fafc;border-bottom:1px solid #e9edf3}
.mapping-page .mapping-uuid{font-size:11px;word-break:break-all;color:#667085}
</style>
<div class="container-fluid mapping-page">
    <div class="mapping-hero mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div><div class="small text-uppercase fw-bold mb-2" style="color:#6b5aa6">Transfer stok antar aplikasi</div><h3 class="fw-bold mb-1">Pemetaan Accessories</h3><p class="text-muted mb-0">Pasangkan Accessories lokal dengan barang yang sesuai pada setiap aplikasi partner. Pemetaan ini digunakan saat sinkronisasi stok.</p></div>
        <a href="{{ route('employe.integration.mapping') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Kembali</a>
    </div>
    @if($errors->any())<div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-exclamation-circle me-1"></i> {{ $errors->first() }}</div>@endif
    @if(session('success'))<div class="alert alert-success border-0 shadow-sm"><i class="fas fa-check-circle me-1"></i> {{ session('success') }}</div>@endif
    @if($catalogError)<div class="alert alert-warning border-0 shadow-sm"><strong>Koneksi katalog:</strong> {{ $catalogError }}</div>@endif
    <div class="row g-4">
        <div class="col-xl-7 col-lg-8">
            <div class="card mapping-panel">
                <div class="card-header"><div class="d-flex align-items-center gap-2"><span class="mapping-step-number"><i class="fas fa-link"></i></span><div><h5 class="mb-0 fw-bold">Buat pasangan barang</h5><small class="text-muted">Ikuti langkah berikut untuk menyimpan mapping.</small></div></div></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('employe.integration.mapping.accessory.store') }}">@csrf
                        <div class="mapping-step mb-4">
                            <span class="mapping-step-number">1</span><div class="flex-grow-1"><label class="form-label" for="mapping-target-app">Aplikasi tujuan</label><select id="mapping-target-app" name="target_system" class="form-select select2" required><option value="">Pilih aplikasi tujuan</option>@foreach($partners as $partner)<option value="{{ $partner->system_code }}" @selected($selectedTarget === $partner->system_code)>{{ $partner->name }}</option>@endforeach</select><small class="text-muted">Pilih sistem yang akan dihubungkan.</small></div>
                        </div>
                        <div class="mapping-step mb-4" id="mapping-division-wrap" style="display:none">
                            <span class="mapping-step-number">2</span><div class="flex-grow-1"><label class="form-label" for="mapping-division">Divisi PenjualanApp</label><select id="mapping-division" class="form-select select2" data-placeholder="Pilih divisi"><option value="">Pilih divisi</option>@foreach($remoteDivisions as $division)<option value="{{ $division['id'] }}">{{ $division['name'] }}</option>@endforeach</select><small class="text-muted">Pilih divisi pemilik accessories di PenjualanApp.</small></div>
                        </div>
                        <div class="mapping-step mb-4">
                            <span class="mapping-step-number">3</span><div class="flex-grow-1"><label class="form-label" for="mapping-local-accessory">Barang di RentalDND</label><select name="accessories_id" id="mapping-local-accessory" class="form-select select2" data-placeholder="Cari Accessories RentalDND" required><option value="">Cari Accessories RentalDND</option>@foreach($accessories as $accessory)<option value="{{ $accessory->id }}" @selected(old('accessories_id') == $accessory->id)>{{ $accessory->name }}</option>@endforeach</select><small class="text-muted">Pilih barang yang akan dipasangkan dari katalog RentalDND.</small></div>
                        </div>
                        <div class="mapping-step mb-4" id="mapping-remote-wrap" style="display:none">
                            <span class="mapping-step-number">4</span><div class="flex-grow-1"><label class="form-label" for="mapping-remote-accessory">Barang pasangan di aplikasi tujuan</label><select name="remote_accessories_id" id="mapping-remote-accessory" class="form-select select2" data-placeholder="Pilih Accessories aplikasi tujuan"><option value="">Pilih barang</option>@foreach($remoteAccessories as $item)<option value="{{ $item['remote_item_id'] }}" data-division="{{ $item['division_id'] ?? '' }}">{{ $item['name'] }}@if(!empty($item['code'])) — {{ $item['code'] }}@endif</option>@endforeach</select><small class="text-muted">Untuk PenjualanApp, daftar difilter sesuai divisi yang dipilih.</small></div>
                        </div>
                        <div class="mapping-help small mb-3"><i class="fas fa-info-circle text-primary me-1"></i> Mapping hanya menghubungkan identitas barang. Proses ini <strong>tidak mengubah stok</strong>.</div>
                        <div id="mapping-suggestion" class="small text-primary mb-3" aria-live="polite"></div>
                        <div class="d-flex justify-content-end"><button class="btn btn-primary px-4" {{ empty($remoteAccessories) ? 'disabled' : '' }}><i class="fas fa-check me-1"></i> Simpan Mapping</button></div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-5 col-lg-4">
            <div class="card mapping-panel h-100"><div class="card-header"><h6 class="fw-bold mb-0">Panduan mapping</h6></div><div class="card-body">
                <div class="d-flex gap-3 mb-3"><i class="fas fa-search text-primary mt-1"></i><div><strong class="d-block">Cari berdasarkan nama/kode</strong><small class="text-muted">Gunakan pencarian untuk menemukan barang dengan cepat.</small></div></div>
                <div class="d-flex gap-3 mb-3"><i class="fas fa-filter text-primary mt-1"></i><div><strong class="d-block">Pilih divisi tujuan</strong><small class="text-muted">Accessories yang ditampilkan hanya berasal dari divisi tersebut.</small></div></div>
                <div class="d-flex gap-3"><i class="fas fa-shield-alt text-primary mt-1"></i><div><strong class="d-block">Identitas tersinkron</strong><small class="text-muted">UUID integrasi menjaga hubungan barang di kedua aplikasi.</small></div></div>
                <hr><div class="d-flex justify-content-between small"><span class="text-muted">Divisi tersedia</span><strong>{{ count($remoteDivisions) }}</strong></div><div class="d-flex justify-content-between small mt-2"><span class="text-muted">Mapping tersimpan</span><strong>{{ $accessoryMappings->total() }}</strong></div>
            </div></div>
        </div>
        <div class="col-12">
            <div class="card mapping-panel"><div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2"><div><h5 class="fw-bold mb-0">Mapping tersimpan</h5><small class="text-muted">Daftar pasangan barang yang sudah terhubung.</small></div><span class="badge bg-light text-dark border">{{ $accessoryMappings->total() }} mapping</span></div>
                <div class="card-body p-0"><div class="table-responsive"><table id="savedAccessoryMappings" class="table table-hover align-middle mb-0"><thead><tr><th class="ps-3">Accessories RentalDND</th><th>Accessories Aplikasi Tujuan</th><th>UUID Integrasi</th><th class="text-end pe-3">Aksi</th></tr></thead><tbody>
                    @forelse($accessoryMappings as $mapping)
                        @php($remoteMatch = collect($remoteAccessories)->firstWhere('remote_item_id', $mapping->remote_accessories_id))
                        <tr><td class="ps-3 fw-semibold">{{ $mapping->accessory?->name ?? 'Barang tidak tersedia' }}</td><td>{{ $remoteMatch['name'] ?? 'ID '.$mapping->remote_accessories_id }}</td><td><span class="mapping-uuid">{{ $mapping->integration_uuid }}</span></td><td class="text-end pe-3"><form method="POST" action="{{ route('employe.integration.mapping.accessory.destroy', $mapping) }}" onsubmit="return confirm('Hapus mapping ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-alt me-1"></i> Hapus</button></form></td></tr>
                    @empty<tr><td colspan="4" class="text-center text-muted py-5"><i class="fas fa-link fa-2x d-block mb-2 opacity-50"></i>Belum ada mapping. Buat pasangan barang melalui form di atas.</td></tr>@endforelse
                </tbody></table></div>{{ $accessoryMappings->links() }}</div>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    function initMappingSelectors() {
        const local = document.getElementById('mapping-local-accessory');
        const remote = document.getElementById('mapping-remote-accessory');
        const output = document.getElementById('mapping-suggestion');
        const target = document.getElementById('mapping-target-app');
        const division = document.getElementById('mapping-division');
        const divisionWrap = document.getElementById('mapping-division-wrap');
        const remoteWrap = document.getElementById('mapping-remote-wrap');

        if (!local || !remote || !output || !target || !division || !divisionWrap || !remoteWrap) return;
        if (target.dataset.mappingInitialized === '1') return;
        target.dataset.mappingInitialized = '1';

        const hasSelect2 = () => !!(window.jQuery && window.jQuery.fn && window.jQuery.fn.select2);
        // Simpan opsi awal agar daftar dapat dibangun ulang tanpa kehilangan data katalog.
        const originalRemoteOptions = Array.from(remote.options).map(option => option.cloneNode(true));
        const refreshCatalog = function () {
            const isPenjualan = target.value.trim().toLowerCase() === 'penjualan';
            const divisionSelected = !isPenjualan || division.value !== '';
            const enabled = target.value !== '' && divisionSelected;

            divisionWrap.style.display = isPenjualan ? '' : 'none';
            division.required = isPenjualan;
            remoteWrap.style.display = enabled ? '' : 'none';
            remote.required = enabled;

            // Hanya tampilkan placeholder sebelum divisi dipilih, lalu tampilkan
            // accessories milik divisi tersebut saja (termasuk hasil pencarian Select2).
            const visibleOptions = originalRemoteOptions.filter(option =>
                !option.value || (enabled && (!isPenjualan || option.dataset.division === division.value))
            );
            remote.replaceChildren(...visibleOptions.map(option => option.cloneNode(true)));
            remote.value = '';
            output.textContent = '';

            if (hasSelect2()) {
                window.jQuery(remote).val('').trigger('change.select2');
                window.jQuery(division).trigger('change.select2');
            }
        };

        const resetDivision = function () {
            const url = new URL(window.location.href);
            if (target.value) url.searchParams.set('target_system', target.value);
            else url.searchParams.delete('target_system');
            url.searchParams.delete('division_id');
            window.location.href = url.toString();
        };

        // Kedua dropdown dapat diinisialisasi oleh Select2 dari layout.
        // Gunakan event jQuery agar perubahan pilihan Select2 selalu tertangkap.
        if (hasSelect2()) {
            window.jQuery(target)
                .off('change.mappingCatalog')
                .on('change.mappingCatalog', resetDivision);

            window.jQuery(division)
                .off('change.mappingCatalog')
                .on('change.mappingCatalog', refreshCatalog);
        } else {
            target.addEventListener('change', resetDivision);
            division.addEventListener('change', refreshCatalog);
        }

        refreshCatalog();

        const normalize = value => (value || '').toLowerCase().normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, ' ').trim();
        const score = (left, right) => {
            const a = normalize(left).split(' ').filter(Boolean);
            const b = new Set(normalize(right).split(' ').filter(Boolean));
            if (!a.length || !b.size) return 0;
            return a.filter(token => b.has(token)).length / Math.max(a.length, b.size);
        };

        local.addEventListener('change', function () {
            const selected = local.options[local.selectedIndex];
            if (!selected || !selected.value) {
                output.textContent = '';
                return;
            }

            let best = null;
            let bestScore = 0;
            Array.from(remote.options).forEach(option => {
                if (!option.value || option.disabled) return;
                const currentScore = score(selected.textContent, option.textContent);
                if (currentScore > bestScore) {
                    best = option;
                    bestScore = currentScore;
                }
            });

            if (best && bestScore >= 0.5) {
                output.textContent = 'Saran kecocokan (' + Math.round(bestScore * 100) + '%): ';
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-sm btn-link p-0 align-baseline';
                button.textContent = best.textContent.trim();
                button.addEventListener('click', function () {
                    remote.value = best.value;
                    if (hasSelect2()) window.jQuery(remote).trigger('change');
                    else remote.dispatchEvent(new Event('change', { bubbles: true }));
                });
                output.appendChild(button);
            } else {
                output.textContent = 'Belum ditemukan pasangan yang cukup mirip. Silakan pilih secara manual.';
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMappingSelectors, { once: true });
    } else {
        initMappingSelectors();
    }
})();
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.DataTable) {
        const table = window.jQuery('#savedAccessoryMappings');
        if (table.length && !window.jQuery.fn.DataTable.isDataTable(table[0])) {
            table.DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Semua']],
                ordering: true,
                searching: true,
                responsive: true,
                autoWidth: false,
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_–_END_ dari _TOTAL_ mapping',
                    infoEmpty: 'Belum ada mapping',
                    zeroRecords: 'Mapping tidak ditemukan',
                    emptyTable: 'Belum ada mapping tersimpan',
                    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                },
                columnDefs: [{ targets: -1, orderable: false, searchable: false }]
            });
        }
    }
});
</script>
@endsection
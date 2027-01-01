@php
    $role = $dashboardRole ?? 'manager';
    $isWarehouse = $role === 'employe';
    $isAdmin = $role === 'admin';
    $isSuper = $role === 'superadmin';
    $pageTitle = $isWarehouse ? 'Warehouse Overview' : ($isAdmin ? 'Customer & Rental Desk' : ($isSuper ? 'Executive Overview' : 'Business Overview'));
    $pageDescription = $isWarehouse
        ? 'Pantau kesiapan alat, kondisi inventaris, dan aktivitas operasional gudang.'
        : ($isAdmin
            ? 'Kelola pelayanan pelanggan, transaksi rental, dan tindak lanjut administrasi.'
            : 'Pantau performa rental, kondisi aset, dan aktivitas bisnis dalam satu ringkasan.');
    $metrics = $isWarehouse ? [
        ['label' => 'Total alat', 'value' => $item ?? 0, 'hint' => 'Seluruh inventaris alat', 'icon' => 'bx-box', 'tone' => 'purple'],
        ['label' => 'Perawatan', 'value' => $maintenance ?? 0, 'hint' => 'Alat perlu pemeriksaan', 'icon' => 'bx-wrench', 'tone' => 'amber'],
        ['label' => 'Rental aktif', 'value' => $rental ?? 0, 'hint' => 'Sedang digunakan', 'icon' => 'bx-calendar-check', 'tone' => 'blue'],
        ['label' => 'Segera kembali', 'value' => $jumlah ?? 0, 'hint' => 'Dalam rentang pemantauan', 'icon' => 'bx-time-five', 'tone' => 'green'],
    ] : [
        ['label' => 'Rental aktif', 'value' => $isAdmin ? ($rentalss ?? 0) : ($rental ?? 0), 'hint' => 'Transaksi berjalan', 'icon' => 'bx-calendar-check', 'tone' => 'purple'],
        ['label' => $isAdmin ? 'Total transaksi' : 'Riwayat rental', 'value' => $history ?? 0, 'hint' => 'Data rental tercatat', 'icon' => 'bx-history', 'tone' => 'blue'],
        ['label' => 'Perlu perhatian', 'value' => $problem ?? 0, 'hint' => 'Rental bermasalah', 'icon' => 'bx-error-circle', 'tone' => 'amber'],
        ['label' => $isAdmin ? 'Pelanggan' : ($isSuper ? 'Pelanggan' : 'Perawatan alat'), 'value' => $isAdmin || $isSuper ? ($customer ?? 0) : ($maintenance ?? 0), 'hint' => $isAdmin || $isSuper ? 'Terdaftar di aplikasi' : 'Inventaris perlu pemeriksaan', 'icon' => $isAdmin || $isSuper ? 'bx-group' : 'bx-wrench', 'tone' => 'green'],
    ];
    $categoryRows = $itemsByCategory ?? collect();
    $maxCategory = max(1, (int) $categoryRows->max('total'));
    $quickLinks = $isWarehouse ? [] : ($isAdmin ? [
        ['route' => 'admin.rental.index', 'label' => 'Kelola rental', 'icon' => 'bx-calendar-check', 'desc' => 'Transaksi dan status rental'],
        ['route' => 'admin.customer.index', 'label' => 'Data pelanggan', 'icon' => 'bx-group', 'desc' => 'Informasi pelanggan'],
        ['route' => 'admin.rental.history', 'label' => 'Riwayat rental', 'icon' => 'bx-history', 'desc' => 'Transaksi sebelumnya'],
    ] : ($isSuper ? [
        ['route' => 'superadmin.rental.index', 'label' => 'Kelola rental', 'icon' => 'bx-calendar-check', 'desc' => 'Pantau seluruh transaksi'],
        ['route' => 'superadmin.customer.index', 'label' => 'Data pelanggan', 'icon' => 'bx-group', 'desc' => 'Basis data pelanggan'],
        ['route' => 'rental.history', 'label' => 'Riwayat rental', 'icon' => 'bx-history', 'desc' => 'Riwayat operasional'],
    ] : [
        ['route' => 'manager.rental.index', 'label' => 'Daftar rental', 'icon' => 'bx-calendar-check', 'desc' => 'Pantau transaksi aktif'],
        ['route' => 'manager.rental.report', 'label' => 'Analisis rental', 'icon' => 'bx-bar-chart-alt-2', 'desc' => 'Evaluasi performa rental'],
        ['route' => 'manager.pembayaran.index', 'label' => 'Pembayaran', 'icon' => 'bx-wallet', 'desc' => 'Pantau administrasi pembayaran'],
    ]));
@endphp

<style>
.dnd-dashboard{--dnd-primary:#4b266a;--dnd-deep:#321747;--dnd-accent:#9270b2;--dnd-soft:#f2edf7;--dnd-line:#e9e1ef;--dnd-ink:#30243b;--dnd-muted:#877b91;color:var(--dnd-ink);font-family:'DM Sans','Roboto',sans-serif}
.dnd-dashboard .dash-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:18px;margin:4px 0 20px}.dnd-dashboard .eyebrow{font-size:10px;font-weight:800;letter-spacing:.2em;color:var(--dnd-accent)}.dnd-dashboard h1{font-size:clamp(25px,3vw,35px);font-weight:800;color:var(--dnd-deep);margin:7px 0}.dnd-dashboard .intro{font-size:13px;color:var(--dnd-muted);max-width:650px}.dnd-dashboard .date-stamp{padding:10px 14px;border:1px solid var(--dnd-line);border-radius:12px;background:#fff;color:#6f607c;font-size:12px;white-space:nowrap}
.dnd-dashboard .hero{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:20px;padding:25px 28px;border-radius:19px;color:#fff;background:linear-gradient(115deg,#321747 0%,#4b266a 58%,#80609b 100%);box-shadow:0 12px 28px rgba(75,38,106,.13)}.dnd-dashboard .hero:after{content:"";position:absolute;width:240px;height:240px;border:1px solid #ffffff35;border-radius:50%;right:5%;top:-175px;box-shadow:0 0 0 32px #ffffff0d,0 0 0 66px #ffffff09}.dnd-dashboard .hero small{font-size:10px;font-weight:800;letter-spacing:.2em;color:#dfcdec}.dnd-dashboard .hero strong{display:block;font-size:22px;font-weight:800;margin:8px 0}.dnd-dashboard .hero p{font-size:13px;color:#eee5f4;margin:0;max-width:650px}.dnd-dashboard .hero-icon{z-index:1;display:grid;place-items:center;width:58px;height:58px;border:1px solid #ffffff55;border-radius:16px;font-size:27px;color:#fff}
.dnd-dashboard .metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;margin:16px 0}.dnd-dashboard .metric{min-width:0;padding:17px;background:#fff;border:1px solid var(--dnd-line);border-radius:15px;box-shadow:0 7px 20px rgba(58,31,78,.045);transition:.2s}.dnd-dashboard .metric:hover{transform:translateY(-3px);box-shadow:0 14px 26px rgba(58,31,78,.09)}.dnd-dashboard .metric-top{display:flex;justify-content:space-between;align-items:center}.dnd-dashboard .metric-icon{width:39px;height:39px;display:grid;place-items:center;border-radius:12px;font-size:19px}.dnd-dashboard .metric-icon.purple{background:#f1eaf7;color:#704a8d}.dnd-dashboard .metric-icon.blue{background:#eaf2fb;color:#3975aa}.dnd-dashboard .metric-icon.amber{background:#fbf3e8;color:#a97936}.dnd-dashboard .metric-icon.green{background:#eaf6f0;color:#398568}.dnd-dashboard .metric small{font-size:11px;color:#91869a}.dnd-dashboard .metric b{display:block;font-size:29px;font-weight:800;color:var(--dnd-deep);margin:12px 0 3px}.dnd-dashboard .metric span{font-size:11px;color:#958a9d}
.dnd-dashboard .dashboard-grid{display:grid;grid-template-columns:1.08fr .92fr;gap:15px}.dnd-dashboard .panel{min-width:0;background:#fff;border:1px solid var(--dnd-line);border-radius:16px;padding:20px}.dnd-dashboard .panel-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:16px}.dnd-dashboard .panel h2{font-size:15px;font-weight:800;color:var(--dnd-deep);margin:0}.dnd-dashboard .panel p{font-size:11px;color:#958a9d;margin:5px 0 0}.dnd-dashboard .live-tag{padding:5px 9px;border-radius:20px;background:#f2edf7;color:#76558f;font-size:9px;font-weight:800;letter-spacing:.08em;white-space:nowrap}.dnd-dashboard .category-row{display:grid;grid-template-columns:105px 1fr 34px;gap:10px;align-items:center;margin:14px 0;font-size:12px;color:#766982}.dnd-dashboard .category-track{height:9px;border-radius:20px;background:#f1edf4;overflow:hidden}.dnd-dashboard .category-fill{height:100%;border-radius:20px;background:linear-gradient(90deg,#4b266a,#a68ac0)}.dnd-dashboard .category-row b{text-align:right;color:var(--dnd-deep)}.dnd-dashboard .empty{padding:22px;text-align:center;color:#958a9d;font-size:12px}
.dnd-dashboard .quick-link{display:flex;align-items:center;gap:11px;padding:11px 0;border-bottom:1px solid #f1edf4;text-decoration:none;color:#4b3b58}.dnd-dashboard .quick-link:last-child{border-bottom:0}.dnd-dashboard .quick-link:hover{color:var(--dnd-primary);padding-left:4px}.dnd-dashboard .quick-icon{width:35px;height:35px;display:grid;place-items:center;border-radius:10px;background:var(--dnd-soft);color:var(--dnd-primary);font-size:17px}.dnd-dashboard .quick-link strong{display:block;font-size:12px}.dnd-dashboard .quick-link small{font-size:10px;color:#958a9d}.dnd-dashboard .quick-link .bx-chevron-right{margin-left:auto;color:#a99db1}
.dnd-dashboard .rental-panel{margin-top:15px}.dnd-dashboard .table-tools{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px}.dnd-dashboard .search{min-width:190px;padding:8px 11px;border:1px solid var(--dnd-line);border-radius:9px;font-size:12px;outline:none}.dnd-dashboard .search:focus{border-color:var(--dnd-accent);box-shadow:0 0 0 3px rgba(146,112,178,.12)}.dnd-dashboard table{width:100%;border-collapse:collapse;font-size:12px}.dnd-dashboard th{padding:11px 8px;text-align:left;color:#92869a;background:#faf8fb;border-bottom:1px solid var(--dnd-line);font-size:10px;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap}.dnd-dashboard td{padding:12px 8px;color:#62556c;border-bottom:1px solid #f2eef5}.dnd-dashboard .status{display:inline-block;padding:5px 9px;border-radius:20px;background:#f1eaf7;color:#704a8d;font-size:10px;font-weight:700}
@media(max-width:950px){.dnd-dashboard .metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.dnd-dashboard .dashboard-grid{grid-template-columns:1fr}.dnd-dashboard .dash-heading{align-items:flex-start;flex-direction:column}}@media(max-width:520px){.dnd-dashboard .hero{padding:20px}.dnd-dashboard .metrics{gap:9px}.dnd-dashboard .metric{padding:13px}.dnd-dashboard .metric b{font-size:25px}.dnd-dashboard .panel{padding:15px}.dnd-dashboard .category-row{grid-template-columns:82px 1fr 28px}}

/* Dashboard refresh: clean operational workspace */
.dnd-dashboard{--dnd-primary:#ff8400;--dnd-deep:#292929;--dnd-accent:#ff8400;--dnd-soft:#fff3e5;--dnd-line:#ececec;--dnd-ink:#292929;--dnd-muted:#858585;background:#f7f8fa;padding:18px;border-radius:18px}
.dnd-dashboard .hero{display:none}
.dnd-dashboard .dash-heading{align-items:center;margin:0 0 20px;padding:4px 2px 12px}
.dnd-dashboard .eyebrow{color:#ff8400}
.dnd-dashboard h1{color:#242424;font-size:clamp(24px,2.6vw,32px);font-weight:750}
.dnd-dashboard .date-stamp{border:1px solid #ececec;border-radius:12px;box-shadow:0 3px 14px #00000006}
.dnd-dashboard .metrics{gap:14px;margin:0 0 16px}
.dnd-dashboard .metric{border:1px solid #ececec;border-radius:16px;padding:18px;background:#fff;box-shadow:0 4px 18px #1c253008}
.dnd-dashboard .metric-icon.purple,.dnd-dashboard .metric-icon.blue,.dnd-dashboard .metric-icon.amber,.dnd-dashboard .metric-icon.green{background:#fff3e5;color:#ff8400}
.dnd-dashboard .metric b{color:#252525}
.dnd-dashboard .dashboard-grid{grid-template-columns:minmax(0,1.55fr) minmax(280px,.9fr);gap:14px}
.dnd-dashboard .panel{border:1px solid #ececec;border-radius:16px;box-shadow:0 4px 18px #1c253008;padding:19px}
.dnd-dashboard .panel h2{color:#292929}
.dnd-dashboard .live-tag,.dnd-dashboard .quick-icon,.dnd-dashboard .status{background:#fff3e5;color:#e87900}
.dnd-dashboard .category-fill{background:linear-gradient(90deg,#ff8400,#ffc078)}
.dnd-dashboard .quick-link{color:#4b4b4b}
.dnd-dashboard .quick-link:hover{color:#ff8400}
.dnd-dashboard .rental-panel{margin-top:14px}
@media(max-width:950px){.dnd-dashboard .dashboard-grid{grid-template-columns:1fr}}

</style>

<div class="dnd-dashboard">
    <header class="dash-heading">
        <div><div class="eyebrow">RENTAL DND / OPERATIONAL DASHBOARD</div><h1>{{ $pageTitle }}</h1><div class="intro">{{ $pageDescription }}</div></div>
        <div class="date-stamp"><i class="bx bx-calendar me-1"></i>{{ now()->translatedFormat('d F Y') }}</div>
    </header>

    <section class="hero">
        <div><small>{{ strtoupper($role) }} WORKSPACE</small><strong>{{ $pageTitle }}</strong><p>{{ $pageDescription }} Semua ringkasan menggunakan data operasional aplikasi.</p></div>
        <div class="hero-icon"><i class="bx bx-grid-alt"></i></div>
    </section>

    <section class="metrics">
        @foreach($metrics as $metric)
            <article class="metric">
                <div class="metric-top"><small>{{ $metric['label'] }}</small><span class="metric-icon {{ $metric['tone'] }}"><i class="bx {{ $metric['icon'] }}"></i></span></div>
                <b>{{ number_format((int) $metric['value'], 0, ',', '.') }}</b>
                <span>{{ $metric['hint'] }}</span>
            </article>
        @endforeach
    </section>

    <div class="dashboard-grid">
        <section class="panel">
            <div class="panel-head"><div><h2>Komposisi inventaris</h2><p>Jumlah alat berdasarkan kategori inventaris.</p></div><span class="live-tag">DATA TERKINI</span></div>
            @forelse($categoryRows as $categoryRow)
                <div class="category-row">
                    <span>{{ \Illuminate\Support\Str::limit(optional($categoryRow->cat)->name ?? 'Tanpa kategori', 17) }}</span>
                    <div class="category-track"><div class="category-fill" style="width:{{ min(100, ((int) $categoryRow->total / $maxCategory) * 100) }}%"></div></div>
                    <b>{{ number_format((int) $categoryRow->total, 0, ',', '.') }}</b>
                </div>
            @empty
                <div class="empty">Belum ada data kategori inventaris.</div>
            @endforelse
        </section>

        <section class="panel">
            <div class="panel-head"><div><h2>{{ $isWarehouse ? 'Fokus operasional gudang' : 'Akses operasional' }}</h2><p>{{ $isWarehouse ? 'Ringkasan yang perlu diperhatikan tim gudang.' : 'Pintasan menuju area kerja sesuai hak akses.' }}</p></div></div>
            @if($isWarehouse)
                <div class="quick-link"><span class="quick-icon"><i class="bx bx-box"></i></span><div><strong>Inventaris alat</strong><small>Pantau jumlah dan ketersediaan alat</small></div></div>
                <div class="quick-link"><span class="quick-icon"><i class="bx bx-wrench"></i></span><div><strong>Perawatan alat</strong><small>Periksa unit yang membutuhkan penanganan</small></div></div>
                <div class="quick-link"><span class="quick-icon"><i class="bx bx-transfer-alt"></i></span><div><strong>Integrasi stok</strong><small>Kelola permintaan dan transfer antar aplikasi</small></div></div>
            @else
                @foreach($quickLinks as $link)
                    @if(\Illuminate\Support\Facades\Route::has($link['route']))
                        <a class="quick-link" href="{{ route($link['route']) }}"><span class="quick-icon"><i class="bx {{ $link['icon'] }}"></i></span><div><strong>{{ $link['label'] }}</strong><small>{{ $link['desc'] }}</small></div><i class="bx bx-chevron-right"></i></a>
                    @endif
                @endforeach
                @if(empty($quickLinks))
                    <div class="empty">Tidak ada pintasan yang tersedia untuk role ini.</div>
                @endif
            @endif
        </section>
    </div>

    @if(isset($rentals) && $rentals->isNotEmpty())
        <section class="panel rental-panel">
            <div class="table-tools"><div><h2>Jadwal pengembalian terdekat</h2><p>Rental aktif yang masuk rentang pemantauan.</p></div><input class="search" id="dndRentalSearch" type="search" placeholder="Cari pelanggan / nomor PO..."></div>
            <div style="overflow-x:auto"><table><thead><tr><th>Pelanggan / Perusahaan</th><th>No. PO</th><th>Accessories</th><th>Tanggal kembali</th><th>Status</th></tr></thead><tbody>
                @foreach($rentals as $rentalRow)
                    <tr data-rental-search="{{ strtolower(($rentalRow->name_company ?? '').' '.($rentalRow->no_po ?? '').' '.($rentalRow->access ?? '')) }}">
                        <td><strong>{{ $rentalRow->name_company ?? 'Pelanggan' }}</strong></td><td>{{ $rentalRow->no_po ?? '-' }}</td><td>{{ \Illuminate\Support\Str::limit($rentalRow->access ?? '-', 35) }}</td><td>{{ $rentalRow->date_end ? \Carbon\Carbon::parse($rentalRow->date_end)->translatedFormat('d M Y') : '-' }}</td><td><span class="status">Aktif</span></td>
                    </tr>
                @endforeach
            </tbody></table></div>
        </section>
    @endif
</div>

<script>
(function () {
    const input = document.getElementById('dndRentalSearch');
    if (!input) return;
    input.addEventListener('input', function () {
        const query = this.value.toLowerCase().trim();
        document.querySelectorAll('[data-rental-search]').forEach(function (row) {
            row.hidden = !row.dataset.rentalSearch.includes(query);
        });
    });
})();
</script>
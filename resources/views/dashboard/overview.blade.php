@php
    $role = $dashboardRole ?? 'manager';
    $isWarehouse = $role === 'employe';
    $isAdmin = $role === 'admin';
    $isSuper = $role === 'superadmin';
    $pageTitle = $isWarehouse ? 'Dashboard Gudang' : ($isAdmin ? 'Dashboard Admin' : ($isSuper ? 'Dashboard Super Admin' : 'Dashboard Manager'));
    $pageDescription = $isWarehouse
        ? 'Pantau ketersediaan alat, kondisi inventaris, dan jadwal pengembalian.'
        : 'Pantau penyewaan, pelanggan, inventaris, dan aktivitas operasional Rental DND.';
    $categoryRows = $itemsByCategory ?? collect();
    $maxCategory = max(1, (int) $categoryRows->max('total'));
    $rentalCount = (int) ($isAdmin ? ($rentalss ?? 0) : ($rental ?? 0));
    $totalItems = (int) ($item ?? $categoryRows->sum('total'));
    $availableItems = (int) $categoryRows->sum('available');
    $totalRecordedRentals = (int) ($history ?? 0) + $rentalCount + (int) ($problem ?? 0);
    $attentionCount = (int) ($jumlah ?? 0);
    $rentalRows = collect($rentals ?? []);
    $upcomingRentals = $rentalRows->sortBy('date_end')->take(6);
    $today = now();
    $monthStart = $today->copy()->startOfMonth();
    $monthDays = $monthStart->daysInMonth;
    $firstWeekday = $monthStart->dayOfWeekIso % 7;
    $dueDays = $rentalRows->filter(fn ($row) => !empty($row->date_end))->map(fn ($row) => \Carbon\Carbon::parse($row->date_end)->day)->unique()->values()->all();
    $quickLinks = $isWarehouse ? [] : ($isAdmin ? [
        ['route' => 'admin.rental.index', 'label' => 'Data penyewaan', 'icon' => 'bx-calendar-check'],
        ['route' => 'admin.customer.index', 'label' => 'Data pelanggan', 'icon' => 'bx-group'],
        ['route' => 'admin.rental.history', 'label' => 'Riwayat penyewaan', 'icon' => 'bx-history'],
    ] : ($isSuper ? [
        ['route' => 'superadmin.rental.index', 'label' => 'Data penyewaan', 'icon' => 'bx-calendar-check'],
        ['route' => 'superadmin.customer.index', 'label' => 'Data pelanggan', 'icon' => 'bx-group'],
        ['route' => 'rental.history', 'label' => 'Riwayat penyewaan', 'icon' => 'bx-history'],
    ] : [
        ['route' => 'manager.rental.index', 'label' => 'Data penyewaan', 'icon' => 'bx-calendar-check'],
        ['route' => 'manager.rental.report', 'label' => 'Laporan penyewaan', 'icon' => 'bx-bar-chart-alt-2'],
        ['route' => 'manager.pembayaran.index', 'label' => 'Pembayaran', 'icon' => 'bx-wallet'],
    ]));
@endphp

<style>
.dnd-v3{--orange:#ff8400;--ink:#24190f;--muted:#786b60;--line:#f0dfce;--cream:#fffaf5;--soft:#fff0df;color:var(--ink);background:var(--cream);padding:18px;border-radius:18px;font-family:'DM Sans','Roboto',sans-serif}
.dnd-v3 *{box-sizing:border-box}.dnd-v3 .v3-heading{display:flex;justify-content:space-between;align-items:center;gap:14px;margin:0 0 18px}.dnd-v3 .v3-heading h1{font-size:25px;font-weight:800;margin:0 0 4px;color:var(--ink)}.dnd-v3 .v3-heading p{font-size:12px;color:var(--muted);margin:0}.dnd-v3 .v3-date{background:#fff;border:1px solid var(--line);border-radius:10px;padding:9px 12px;font-size:12px;white-space:nowrap}
.dnd-v3 .v3-hero{background:var(--orange);border-radius:19px;padding:22px 24px;color:#21170e;margin-bottom:17px}.dnd-v3 .v3-hero-title{font-size:23px;font-weight:850;margin:0 0 2px}.dnd-v3 .v3-hero-sub{font-size:12px;margin:0 0 14px}.dnd-v3 .v3-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0}.dnd-v3 .v3-metric{padding:5px 18px;border-left:1px solid #a95800}.dnd-v3 .v3-metric:first-child{padding-left:0;border-left:0}.dnd-v3 .v3-metric small{display:block;font-size:12px}.dnd-v3 .v3-metric strong{display:block;font-size:31px;line-height:1.12;font-weight:850}.dnd-v3 .v3-metric span{display:block;font-size:10px;margin-top:3px}
.dnd-v3 .v3-layout{display:grid;grid-template-columns:minmax(0,2.1fr) minmax(250px,.9fr);gap:14px}.dnd-v3 .v3-panel{background:#fff;border:1px solid var(--line);border-radius:16px;padding:17px;min-width:0}.dnd-v3 .v3-panel h2{font-size:15px;font-weight:800;margin:0 0 13px;color:var(--ink)}.dnd-v3 .v3-board{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:11px}.dnd-v3 .v3-lane{background:var(--soft);border-radius:14px;padding:10px;min-width:0;border-top:3px solid var(--orange)}.dnd-v3 .v3-lane.late{border-top-color:#c51c1c}.dnd-v3 .v3-lane.done{border-top-color:#24733c}.dnd-v3 .v3-lane-head{display:flex;justify-content:space-between;gap:5px;font-size:12px;font-weight:800;margin:0 0 9px}.dnd-v3 .v3-lane-head span:last-child{font-variant-numeric:tabular-nums}.dnd-v3 .v3-rental-card{background:#fff;border-radius:11px;padding:11px;margin-top:8px;box-shadow:0 3px 9px #4d2a100d;min-width:0}.dnd-v3 .v3-rental-card strong{display:block;font-size:11px;overflow-wrap:anywhere}.dnd-v3 .v3-rental-card span,.dnd-v3 .v3-rental-card small{display:block;font-size:10px;margin-top:3px;color:#66584d;overflow-wrap:anywhere}.dnd-v3 .v3-empty{font-size:10px;color:#8c7c70;padding:8px 2px}
.dnd-v3 .v3-calendar-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}.dnd-v3 .v3-calendar-head strong{font-size:14px}.dnd-v3 .v3-calendar{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px;text-align:center}.dnd-v3 .v3-calendar span{font-size:10px;padding:7px 1px;border-radius:8px}.dnd-v3 .v3-calendar .weekday{font-weight:800;color:#78685b}.dnd-v3 .v3-calendar .day{color:#35271c}.dnd-v3 .v3-calendar .marked{background:#ffe1c2}.dnd-v3 .v3-calendar .today{background:var(--orange);color:#21170e;font-weight:850}.dnd-v3 .v3-note{font-size:10px;color:#786b60;margin:12px 0 0}
.dnd-v3 .v3-bottom{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(260px,.8fr);gap:14px;margin-top:14px}.dnd-v3 .v3-table-wrap{overflow-x:auto}.dnd-v3 table{width:100%;border-collapse:collapse;min-width:480px}.dnd-v3 th{text-align:left;font-size:10px;color:#78685b;padding:8px;border-bottom:1px solid var(--line);text-transform:uppercase}.dnd-v3 td{font-size:11px;padding:10px 8px;border-bottom:1px solid #f4e9df}.dnd-v3 .v3-pill{display:inline-block;padding:4px 8px;border-radius:20px;background:#fff0df;color:#b65f00;font-size:10px;font-weight:750}.dnd-v3 .v3-stock{margin:12px 0}.dnd-v3 .v3-stock-head{display:flex;justify-content:space-between;gap:8px;font-size:11px;margin-bottom:5px}.dnd-v3 .v3-track{height:8px;border-radius:20px;background:#f2e7dd;overflow:hidden}.dnd-v3 .v3-fill{height:100%;border-radius:20px;background:var(--orange)}.dnd-v3 .v3-links{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}.dnd-v3 .v3-link{display:inline-flex;align-items:center;gap:6px;padding:8px 10px;border:1px solid var(--line);border-radius:9px;color:#5a3b20;text-decoration:none;font-size:11px}.dnd-v3 .v3-link:hover{border-color:var(--orange);color:#b65f00}
@media(max-width:900px){.dnd-v3 .v3-layout,.dnd-v3 .v3-bottom{grid-template-columns:1fr}.dnd-v3 .v3-metrics{grid-template-columns:repeat(2,minmax(0,1fr));row-gap:12px}.dnd-v3 .v3-metric:nth-child(3){border-left:0;padding-left:0}}
@media(max-width:600px){.dnd-v3{padding:12px}.dnd-v3 .v3-heading{align-items:flex-start;flex-direction:column}.dnd-v3 .v3-hero{padding:17px}.dnd-v3 .v3-hero-title{font-size:20px}.dnd-v3 .v3-metric{padding:4px 10px}.dnd-v3 .v3-metric strong{font-size:25px}.dnd-v3 .v3-board{grid-template-columns:1fr}.dnd-v3 .v3-panel{padding:13px}}
</style>

<div class="dnd-v3">
    <header class="v3-heading">
        <div><h1>{{ $pageTitle }}</h1><p>{{ $pageDescription }}</p></div>
        <div class="v3-date"><i class="bx bx-calendar me-1"></i>{{ now()->translatedFormat('l, d F Y') }}</div>
    </header>

    <section class="v3-hero">
        <h2 class="v3-hero-title">Operasional hari ini</h2>
        <p class="v3-hero-sub">Ringkasan data operasional Rental DND · {{ now()->translatedFormat('l, d F Y') }}</p>
        <div class="v3-metrics">
            <div class="v3-metric"><small>Total penyewaan tercatat</small><strong>{{ number_format($totalRecordedRentals,0,',','.') }}</strong><span>Seluruh status transaksi</span></div>
            <div class="v3-metric"><small>Sewa aktif</small><strong>{{ number_format($rentalCount,0,',','.') }}</strong><span>Transaksi sedang berjalan</span></div>
            <div class="v3-metric"><small>Alat tersedia</small><strong>{{ number_format($availableItems,0,',','.') }}</strong><span>Dari {{ number_format($totalItems,0,',','.') }} unit inventaris</span></div>
            <div class="v3-metric"><small>Segera kembali</small><strong>{{ number_format($attentionCount,0,',','.') }}</strong><span>Perlu tindak lanjut</span></div>
        </div>
    </section>

    <div class="v3-layout">
        <section class="v3-panel">
            <h2>Papan penyewaan</h2>
            <div class="v3-board">
                <div class="v3-lane"><div class="v3-lane-head"><span>Booking</span><span>{{ number_format((int)($history ?? 0)) }}</span></div><div class="v3-empty">Ringkasan transaksi booking.</div></div>
                <div class="v3-lane"><div class="v3-lane-head"><span>Disewa</span><span>{{ number_format($rentalCount) }}</span></div>
                    @forelse($upcomingRentals as $row)
                        <article class="v3-rental-card"><strong>{{ $row->access ?: 'Penyewaan alat' }}</strong><span>{{ $row->name_company ?: 'Pelanggan' }}</span><small>Kembali {{ $row->date_end ? \Carbon\Carbon::parse($row->date_end)->translatedFormat('d M Y') : '-' }}</small></article>
                    @empty
                        <div class="v3-empty">Belum ada jadwal pengembalian dalam rentang pemantauan.</div>
                    @endforelse
                </div>
                <div class="v3-lane late"><div class="v3-lane-head"><span>Perlu perhatian</span><span>{{ number_format((int)($problem ?? 0)) }}</span></div><div class="v3-empty">Transaksi yang memerlukan tindak lanjut.</div></div>
            </div>
            <div class="v3-lane done" style="margin-top:10px"><div class="v3-lane-head"><span>Inventaris & riwayat selesai</span><span>{{ number_format((int)($history ?? 0)) }}</span></div><div class="v3-empty">Pantau riwayat penyewaan melalui menu laporan dan riwayat.</div></div>
        </section>

        <section class="v3-panel">
            <div class="v3-calendar-head"><strong>{{ now()->translatedFormat('F Y') }}</strong><i class="bx bx-calendar" style="color:var(--orange);font-size:19px"></i></div>
            <div class="v3-calendar">
                @foreach(['Min','Sen','Sel','Rab','Kam','Jum','Sab'] as $weekday)<span class="weekday">{{ $weekday }}</span>@endforeach
                @for($blank=0;$blank<$firstWeekday;$blank++)<span></span>@endfor
                @for($day=1;$day<=$monthDays;$day++)
                    <span class="day {{ $day === now()->day ? 'today' : (in_array($day,$dueDays) ? 'marked' : '') }}">{{ $day }}</span>
                @endfor
            </div>
            <p class="v3-note">Tanggal berwarna menandai jadwal pengembalian yang masuk daftar pemantauan.</p>
        </section>
    </div>

    <div class="v3-bottom">
        <section class="v3-panel">
            <h2>Jadwal pengembalian terdekat</h2>
            <div class="v3-table-wrap"><table><thead><tr><th>Pelanggan</th><th>No. PO</th><th>Alat / Accessories</th><th>Tanggal kembali</th><th>Status</th></tr></thead><tbody>
                @forelse($upcomingRentals as $row)
                    <tr><td><strong>{{ $row->name_company ?: 'Pelanggan' }}</strong></td><td>{{ $row->no_po ?: '-' }}</td><td>{{ \Illuminate\Support\Str::limit($row->access ?: '-',35) }}</td><td>{{ $row->date_end ? \Carbon\Carbon::parse($row->date_end)->translatedFormat('d M Y') : '-' }}</td><td><span class="v3-pill">Aktif</span></td></tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;color:#8c7c70;padding:22px">Tidak ada pengembalian dalam rentang pemantauan.</td></tr>
                @endforelse
            </tbody></table></div>
            @if(!$isWarehouse)
                <div class="v3-links">@foreach($quickLinks as $link) @if(\Illuminate\Support\Facades\Route::has($link['route']))<a class="v3-link" href="{{ route($link['route']) }}"><i class="bx {{ $link['icon'] }}"></i>{{ $link['label'] }}</a>@endif @endforeach</div>
            @endif
        </section>
        <section class="v3-panel">
            <h2>Stok tersedia</h2>
            @forelse($categoryRows as $category)
                @php $total=(int)$category->total; $available=(int)$category->available; $percent=$total>0?min(100,($available/$total)*100):0; @endphp
                <div class="v3-stock"><div class="v3-stock-head"><span>{{ optional($category->cat)->name ?? 'Tanpa kategori' }}</span><strong>{{ $available }}/{{ $total }}</strong></div><div class="v3-track"><div class="v3-fill" style="width:{{ $percent }}%"></div></div></div>
            @empty
                <div class="v3-empty">Belum ada data inventaris.</div>
            @endforelse
        </section>
    </div>
</div>

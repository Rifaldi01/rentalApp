@extends('layouts.master')

@section('content')
@php
    $dateLabel = now()->translatedFormat('l, d F Y');
    $maxMovement = max(1, collect($monthlyMovement)->flatMap(fn ($row) => [$row['out'], $row['returned']])->max() ?? 0);
@endphp
<style>
.wh-page{--wh-accent:#ff8400;--wh-ink:#2d2118;--wh-muted:#817365;--wh-line:#eee4da;color:var(--wh-ink)}
.wh-page .wh-top{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:20px}
.wh-page h1{font-size:25px;font-weight:800;margin:0}.wh-page .wh-sub{color:var(--wh-muted);font-size:13px;margin:4px 0 0}
.wh-page .wh-action{background:#2d2118;color:#fff;border-radius:10px;padding:11px 16px;text-decoration:none;font-size:13px;font-weight:700}
.wh-page .wh-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:16px}
.wh-page .wh-kpi,.wh-page .wh-panel{background:#fff;border:1px solid var(--wh-line);border-radius:15px;padding:17px;min-width:0}
.wh-page .wh-kpi small{display:block;color:var(--wh-muted);font-size:12px;margin-bottom:8px}
.wh-page .wh-kpi strong{font-size:27px;font-weight:800;line-height:1.2}
.wh-page .wh-kpi span{display:block;color:var(--wh-muted);font-size:11px;margin-top:6px}
.wh-page .wh-row{display:grid;grid-template-columns:1.15fr .85fr;gap:15px;margin-bottom:15px}
.wh-page .wh-row.equal{grid-template-columns:1fr 1fr}
.wh-page h2{font-size:15px;font-weight:800;margin:0 0 14px}
.wh-page .wh-table-wrap{overflow-x:auto}
.wh-page table{width:100%;border-collapse:collapse;min-width:460px}
.wh-page th{font-size:11px;color:var(--wh-muted);font-weight:700;text-align:left;padding:9px 8px;border-bottom:1px solid var(--wh-line)}
.wh-page td{font-size:12px;padding:11px 8px;border-bottom:1px solid #f3eee8;vertical-align:middle}
.wh-page tr:last-child td{border-bottom:0}
.wh-page .wh-empty{text-align:center;color:var(--wh-muted);padding:24px 8px}
.wh-page .wh-pill{display:inline-block;border-radius:20px;padding:4px 8px;font-size:10px;font-weight:700;background:#fff1e2;color:#a65300}
.wh-page .wh-pill.danger{background:#fff0ef;color:#b42318}
.wh-page .wh-bars{height:170px;display:flex;align-items:flex-end;gap:12px;padding:10px 5px 0}
.wh-page .wh-month{flex:1;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:7px}
.wh-page .wh-pair{height:140px;display:flex;align-items:flex-end;gap:4px}
.wh-page .wh-bar{width:13px;border-radius:5px 5px 0 0;min-height:2px}
.wh-page .wh-out{background:#ff8400}.wh-page .wh-in{background:#493323}
.wh-page .wh-month small{font-size:10px;color:var(--wh-muted)}
.wh-page .wh-legend{display:flex;gap:16px;font-size:11px;margin-top:10px;color:var(--wh-muted)}
.wh-page .wh-legend i{display:inline-block;width:8px;height:8px;border-radius:2px;background:#ff8400;margin-right:5px}
.wh-page .wh-legend .in i{background:#493323}
.wh-page .wh-stockline{display:flex;align-items:center;gap:10px;margin:13px 0;font-size:12px}
.wh-page .wh-stockname{width:115px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.wh-page .wh-track{height:10px;flex:1;background:#f2e9e1;border-radius:20px;overflow:hidden}
.wh-page .wh-fill{height:100%;background:#ff8400;border-radius:20px}
.wh-page .wh-percent{font-weight:800;width:35px;text-align:right}
.wh-page .wh-list{display:grid;gap:0}
.wh-page .wh-listitem{display:flex;justify-content:space-between;gap:12px;padding:11px 0;border-bottom:1px solid #f3eee8;font-size:12px}
.wh-page .wh-listitem:last-child{border:0}
.wh-page .wh-muted{color:var(--wh-muted)}
@media(max-width:1050px){.wh-page .wh-kpis{grid-template-columns:repeat(2,1fr)}.wh-page .wh-row,.wh-page .wh-row.equal{grid-template-columns:1fr}}
@media(max-width:560px){.wh-page .wh-top{align-items:flex-start;flex-direction:column}.wh-page h1{font-size:22px}.wh-page .wh-kpis{gap:9px}.wh-page .wh-kpi,.wh-page .wh-panel{padding:13px}.wh-page .wh-kpi strong{font-size:23px}.page-content{padding:14px!important}}
</style>
<div class="wh-page">
    <header class="wh-top">
        <div><h1>Dashboard Gudang</h1><p class="wh-sub">Ringkasan inventaris dan aktivitas operasional · {{ $dateLabel }}</p></div>
        <a class="wh-action" href="{{ route('employe.item.index') }}"><i class="bx bx-package"></i> Kelola inventaris</a>
    </header>

    <section class="wh-kpis">
        <article class="wh-kpi"><small>Alat tersedia</small><strong>{{ number_format($availableItems) }}</strong><span>dari {{ number_format($totalItems) }} alat berserial</span></article>
        <article class="wh-kpi"><small>Alat dalam maintenance</small><strong>{{ number_format($maintenanceItems) }}</strong><span>status maintenance</span></article>
        <article class="wh-kpi"><small>Stok accessories tersedia</small><strong>{{ number_format($accessoryStockAvailable) }}</strong><span>unit siap digunakan</span></article>
        <article class="wh-kpi"><small>Accessories sedang disewa</small><strong>{{ number_format($accessoryRented) }}</strong><span>unit pada rental aktif</span></article>
    </section>

    <section class="wh-row">
        <article class="wh-panel">
            <h2>Agenda gudang hari ini</h2>
            <div class="wh-list">
                <div class="wh-listitem"><span>Pengeluaran alat terjadwal</span><strong>{{ $outgoingToday->count() }}</strong></div>
                <div class="wh-listitem"><span>Rental melewati tanggal kembali</span><strong>{{ $overdueRentalCount }}</strong></div>
                <div class="wh-listitem"><span>Pengembalian alat jatuh tempo</span><strong>{{ $dueRentals->count() }}</strong></div>
                <div class="wh-listitem"><span>Accessories jatuh tempo</span><strong>{{ $accessoryDueRows->count() }}</strong></div>
                <div class="wh-listitem"><span>Rental aktif</span><strong>{{ $activeRentalCount }}</strong></div>
            </div>
        </article>
        <article class="wh-panel">
            <h2>Pergerakan rental 6 bulan</h2>
            <div class="wh-bars">
                @foreach($monthlyMovement as $month)
                    <div class="wh-month">
                        <div class="wh-pair">
                            <div class="wh-bar wh-out" title="Rental aktif: {{ $month['out'] }}" style="height:{{ max(2, $month['out'] / $maxMovement * 100) }}%"></div>
                            <div class="wh-bar wh-in" title="Rental selesai: {{ $month['returned'] }}" style="height:{{ max(2, $month['returned'] / $maxMovement * 100) }}%"></div>
                        </div>
                        <small>{{ $month['label'] }}</small>
                    </div>
                @endforeach
            </div>
            <div class="wh-legend"><span><i></i>Mulai rental</span><span class="in"><i></i>Rental selesai</span></div>
        </article>
    </section>

    <section class="wh-row equal">
        <article class="wh-panel">
            <h2>Daftar pengeluaran alat hari ini</h2>
            <div class="wh-table-wrap"><table><thead><tr><th>Invoice</th><th>Alat</th><th>Pelanggan</th><th>Tanggal kembali</th></tr></thead><tbody>
            @forelse($outgoingToday as $rental)
                <tr><td>{{ $rental->no_inv ?: '#'.$rental->id }}</td><td>{{ $rental->dashboard_item_name }}</td><td>{{ $rental->dashboard_customer }}</td><td>{{ \Carbon\Carbon::parse($rental->date_end)->format('d/m/Y') }}</td></tr>
            @empty<tr><td colspan="4" class="wh-empty">Tidak ada pengeluaran alat terjadwal hari ini.</td></tr>@endforelse
            </tbody></table></div>
        </article>
        <article class="wh-panel">
            <h2>Pengembalian perlu diproses</h2>
            <div class="wh-table-wrap"><table><thead><tr><th>Invoice</th><th>Alat</th><th>Pelanggan</th><th>Jatuh tempo</th></tr></thead><tbody>
            @forelse($dueRentals as $rental)
                <tr><td>{{ $rental->no_inv ?: '#'.$rental->id }}</td><td>{{ $rental->dashboard_item_name }}</td><td>{{ $rental->dashboard_customer }}</td><td><span class="wh-pill danger">{{ \Carbon\Carbon::parse($rental->date_end)->format('d/m/Y') }}</span></td></tr>
            @empty<tr><td colspan="4" class="wh-empty">Tidak ada alat yang jatuh tempo atau terlambat.</td></tr>@endforelse
            </tbody></table></div>
        </article>
    </section>

    <section class="wh-row equal">
        <article class="wh-panel">
            <h2>Utilisasi alat per kategori</h2>
            @forelse($categoryUtilization as $category)
                <div class="wh-stockline"><span class="wh-stockname" title="{{ $category['name'] }}">{{ $category['name'] }}</span><div class="wh-track"><div class="wh-fill" style="width:{{ $category['percent'] }}%"></div></div><span class="wh-percent">{{ $category['percent'] }}%</span></div>
            @empty<p class="wh-empty">Belum ada data kategori alat.</p>@endforelse
        </article>
        <article class="wh-panel">
            <h2>Accessories dengan stok menipis</h2>
            @forelse($lowStockAccessories as $accessory)
                <div class="wh-listitem"><span>{{ $accessory->name }}</span><strong><span class="wh-pill {{ $accessory->stok <= 2 ? 'danger' : '' }}">{{ $accessory->stok }} unit</span></strong></div>
            @empty<p class="wh-empty">Tidak ada accessories dengan stok 5 unit atau kurang.</p>@endforelse
        </article>
    </section>

    <section class="wh-row equal">
        <article class="wh-panel">
            <h2>Maintenance alat</h2>
            @forelse($openItemMaintenance as $maintenance)
                <div class="wh-listitem"><span>{{ optional($maintenance->item)->name ?: 'Alat dihapus' }}<small class="wh-muted d-block">{{ $maintenance->descript }}</small></span><span class="wh-pill">Proses</span></div>
            @empty<p class="wh-empty">Tidak ada maintenance alat aktif.</p>@endforelse
        </article>
        <article class="wh-panel">
            <h2>Maintenance accessories</h2>
            @forelse($openAccessoryMaintenance as $maintenance)
                <div class="wh-listitem"><span>{{ optional($maintenance->accessories)->name ?: 'Accessories dihapus' }}<small class="wh-muted d-block">{{ $maintenance->description }}</small></span><span class="wh-pill">Proses · {{ $maintenance->qty }} unit</span></div>
            @empty<p class="wh-empty">Tidak ada maintenance accessories aktif.</p>@endforelse
        </article>
    </section>
</div>
@endsection

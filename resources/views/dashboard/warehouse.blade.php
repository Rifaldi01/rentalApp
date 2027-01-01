@extends('layouts.master')

@section('content')
@php
    $currencyDate = now()->translatedFormat('d F Y');
    $conditionColors = ['#ff8400', '#4a2a12', '#8b7968'];
    $totalCondition = max(1, collect($conditionStats)->sum('count'));
@endphp
<style>
:root{--wh-orange:#ff8400;--wh-ink:#2b1a0b;--wh-muted:#766657;--wh-line:#f0dfcd;--wh-bg:#fff9f2}
body,.page-wrapper,.page-content{background:var(--wh-bg)!important}
.page-content{padding:22px 24px!important}
.wh-dashboard{color:var(--wh-ink)}
.wh-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:18px}
.wh-head h1{font-size:25px;font-weight:800;margin:0 0 3px;color:var(--wh-ink)}
.wh-head p{margin:0;color:var(--wh-muted);font-size:13px}
.wh-scan{background:#261506;color:#fff!important;border-radius:12px;padding:13px 20px;text-decoration:none;font-size:13px;font-weight:750;display:inline-flex;gap:9px;align-items:center}
.wh-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:17px}
.wh-card{background:#fff;border:1px solid var(--wh-line);border-radius:17px;padding:18px;min-width:0}
.wh-metric small{display:block;color:var(--wh-muted);font-size:13px;margin-bottom:5px}
.wh-metric strong{font-size:29px;line-height:1.2;font-weight:850}
.wh-grid{display:grid;grid-template-columns:1.02fr 1fr;gap:16px;margin-bottom:17px}
.wh-grid h2,.wh-bottom h2{font-size:15px;font-weight:800;margin:0 0 13px}
.wh-table{width:100%;border-collapse:collapse;min-width:420px}
.wh-table th{text-align:left;font-size:11px;color:var(--wh-muted);padding:8px 7px;border-bottom:1px solid var(--wh-line)}
.wh-table td{font-size:12px;padding:11px 7px;border-bottom:1px solid #f4e9df}
.wh-table tr:last-child td{border:0}
.wh-empty{text-align:center;color:var(--wh-muted);padding:20px!important}
.wh-bottom{display:grid;grid-template-columns:1.25fr .9fr;gap:16px;margin-bottom:17px}
.wh-bars{height:205px;display:flex;align-items:flex-end;justify-content:space-around;gap:12px;padding:8px 8px 0}
.wh-month{height:100%;flex:1;display:flex;align-items:center;justify-content:flex-end;flex-direction:column;gap:7px}
.wh-bar-pair{height:170px;display:flex;align-items:flex-end;gap:4px}
.wh-bar{width:15px;min-height:2px;border-radius:5px 5px 0 0}
.wh-bar.out{background:#ff8400}.wh-bar.in{background:#4a2a12}
.wh-month small{font-size:11px;color:var(--wh-muted)}
.wh-legend{display:flex;gap:16px;font-size:11px;margin-top:12px}
.wh-legend span:before{content:'';display:inline-block;width:9px;height:9px;border-radius:2px;background:#ff8400;margin-right:6px}
.wh-legend .in:before{background:#4a2a12}
.wh-donut-wrap{display:flex;align-items:center;justify-content:center;gap:24px;min-height:190px}
.wh-donut{width:145px;height:145px;border-radius:50%;position:relative;flex:0 0 auto}
.wh-donut:after{content:'';position:absolute;inset:22px;background:#fff;border-radius:50%}
.wh-condition-legend{display:grid;gap:10px;font-size:12px}
.wh-condition-legend i{display:inline-block;width:9px;height:9px;border-radius:2px;margin-right:7px}
.wh-bottom-last{display:grid;grid-template-columns:.75fr 1.35fr;gap:16px}
.wh-check{display:flex;align-items:center;gap:10px;margin:14px 0;font-size:12px}
.wh-check input{width:18px;height:18px;accent-color:var(--wh-orange)}
.wh-progress-row{display:flex;align-items:center;gap:10px;margin:15px 0;font-size:12px}
.wh-progress-name{width:105px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.wh-progress-track{height:13px;background:#f1e3d4;border-radius:20px;overflow:hidden;flex:1}
.wh-progress-fill{height:100%;background:var(--wh-orange);border-radius:20px}
.wh-progress-value{font-weight:800;min-width:34px;text-align:right}
.wh-scroll{overflow-x:auto}
@media(max-width:1050px){.wh-metrics{grid-template-columns:repeat(2,1fr)}.wh-grid,.wh-bottom,.wh-bottom-last{grid-template-columns:1fr}}
@media(max-width:560px){.page-content{padding:14px!important}.wh-head{align-items:flex-start;flex-direction:column}.wh-head h1{font-size:22px}.wh-metrics{gap:9px}.wh-card{padding:14px}.wh-metric strong{font-size:24px}.wh-donut-wrap{gap:12px;flex-wrap:wrap}}
</style>
<div class="wh-dashboard">
    <header class="wh-head">
        <div><h1>Dashboard Gudang</h1><p>Data operasional · {{ $currencyDate }}</p></div>
        <a class="wh-scan" href="{{ route('employe.item.index') }}"><i class="bx bx-scan"></i> Scan Barang</a>
    </header>
    <section class="wh-metrics">
        <article class="wh-card wh-metric"><small>Siap keluar hari ini</small><strong>{{ $outgoingToday->count() }}</strong></article>
        <article class="wh-card wh-metric"><small>Harus kembali</small><strong>{{ $incomingToday->count() }}</strong></article>
        <article class="wh-card wh-metric"><small>Unit tersedia</small><strong>{{ $readyItems }}</strong></article>
        <article class="wh-card wh-metric"><small>Dalam servis</small><strong>{{ $serviceItems }}</strong></article>
    </section>
    <section class="wh-grid">
        <article class="wh-card"><h2>Barang keluar hari ini</h2><div class="wh-scroll"><table class="wh-table"><thead><tr><th>Kode</th><th>Alat</th><th>Penyewa</th><th>Status</th></tr></thead><tbody>
        @forelse($outgoingToday as $rental)
            <tr><td>#{{ $rental->id }}</td><td>{{ $rental->dashboard_item_names ?: 'Alat rental' }}</td><td>{{ $rental->dashboard_customer }}</td><td>{{ $rental->status == 1 ? 'Disiapkan' : 'Menunggu' }}</td></tr>
        @empty<tr><td colspan="4" class="wh-empty">Tidak ada barang keluar hari ini.</td></tr>@endforelse
        </tbody></table></div></article>
        <article class="wh-card"><h2>Barang masuk</h2><div class="wh-scroll"><table class="wh-table"><thead><tr><th>Kode</th><th>Alat</th><th>Jadwal</th><th>Cek kondisi</th></tr></thead><tbody>
        @forelse($incomingToday as $rental)
            <tr><td>#{{ $rental->id }}</td><td>{{ $rental->dashboard_item_names ?: 'Alat rental' }}</td><td>{{ \Carbon\Carbon::parse($rental->date_end)->isPast() ? 'Terlambat' : \Carbon\Carbon::parse($rental->date_end)->translatedFormat('d M') }}</td><td>Belum</td></tr>
        @empty<tr><td colspan="4" class="wh-empty">Tidak ada barang yang harus kembali hari ini.</td></tr>@endforelse
        </tbody></table></div></article>
    </section>
    <section class="wh-bottom">
        <article class="wh-card"><h2>Pergerakan barang 6 bulan (transaksi)</h2><div class="wh-bars">
        @php $maxMovement=max(1,collect($monthlyMovement)->flatMap(fn($m)=>[$m['out'],$m['in']])->max() ?? 0); @endphp
        @foreach($monthlyMovement as $month)
            <div class="wh-month"><div class="wh-bar-pair"><div class="wh-bar out" style="height:{{ max(2,$month['out']/$maxMovement*100) }}%"></div><div class="wh-bar in" style="height:{{ max(2,$month['in']/$maxMovement*100) }}%"></div></div><small>{{ $month['label'] }}</small></div>
        @endforeach
        </div><div class="wh-legend"><span>Keluar</span><span class="in">Masuk</span></div></article>
        <article class="wh-card"><h2>Kondisi {{ $totalCondition }} unit</h2><div class="wh-donut-wrap">
            <div class="wh-donut" style="background:conic-gradient(#ff8400 0 {{ $conditionStats[0]['percent'] }}%,#4a2a12 {{ $conditionStats[0]['percent'] }}% {{ $conditionStats[0]['percent'] + $conditionStats[1]['percent'] }}%,#8b7968 {{ $conditionStats[0]['percent'] + $conditionStats[1]['percent'] }}% 100%)"></div>
            <div class="wh-condition-legend">@foreach($conditionStats as $i=>$condition)<div><i style="background:{{ $conditionColors[$i] }}"></i>{{ $condition['label'] }} <b>{{ $condition['percent'] }}%</b></div>@endforeach</div>
        </div></article>
    </section>
    <section class="wh-bottom-last">
        <article class="wh-card"><h2>Checklist pengembalian</h2>
            @foreach(['Unit utama tanpa retak','Baterai dan charger lengkap','Tripod dan prisma','Lensa bersih','Koper dan kunci'] as $check)
                <label class="wh-check"><input type="checkbox"> {{ $check }}</label>
            @endforeach
        </article>
        <article class="wh-card"><h2>Alat sedang disewa per jenis</h2>
            @forelse($rentedByCategory as $category)
                <div class="wh-progress-row"><span class="wh-progress-name" title="{{ $category['name'] }}">{{ $category['name'] }}</span><div class="wh-progress-track"><div class="wh-progress-fill" style="width:{{ $category['percent'] }}%"></div></div><span class="wh-progress-value">{{ $category['percent'] }}%</span></div>
            @empty<div class="wh-empty">Belum ada kategori alat.</div>@endforelse
        </article>
    </section>
</div>
@endsection

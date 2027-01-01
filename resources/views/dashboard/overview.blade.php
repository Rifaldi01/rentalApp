@php
    $role = $dashboardRole ?? 'manager';
    $isWarehouse = $role === 'employe';
    $isAdmin = $role === 'admin';
    $isSuper = $role === 'superadmin';
    $pageTitle = 'Analitik Penyewaan';
    $monthIncome = (int) (($monthlyRevenue[now()->month - 1] ?? 0));
    $monthlyRevenueMillions = collect($monthlyRevenue)->map(fn ($value) => round(((int) $value) / 1000000, 2))->all();
    $currency = fn ($value) => 'Rp' . number_format((int) $value, 0, ',', '.');
    $monthLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $chartMax = max(1, (int) collect($monthlyRevenue)->max());
    $topMax = max(1, (int) ($topItems->max('rental_count') ?? 0));
    $revenueNames = $revenueByItem->pluck('name')->values();
    $revenueValues = $revenueByItem->pluck('revenue')->map(fn ($value) => (int) $value)->values();
    $topNames = $topItems->pluck('name')->values();
    $topValues = $topItems->pluck('rental_count')->map(fn ($value) => (int) $value)->values();
    $weekdayLabels = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
    $weeklyMax = max(1, (int) collect($weeklyActivity)->max());
    $createRoute = $isAdmin ? 'admin.rental.create' : ($isSuper ? 'superadmin.rental.create' : 'manager.rental.create');
@endphp

<style>
    /* SurveyRent / DND dashboard skin */
    :root {
        --dnd-orange: #ff8400;
        --dnd-cream: #fff8f0;
        --dnd-ink: #26180d;
        --dnd-muted: #806f60;
        --dnd-border: #f1dfcc
    }

    body {
        background: var(--dnd-cream) !important
    }

    .page-wrapper {
        background: var(--dnd-cream) !important
    }

    .page-content {
        background: var(--dnd-cream) !important;
        padding: 22px 24px !important
    }

    .dnd-analytics {
        color: var(--dnd-ink);
        font-family: inherit
    }

    .dnd-analytics * {
        box-sizing: border-box
    }

    .dnd-analytics .dash-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        margin-bottom: 18px
    }

    .dnd-analytics .dash-head h1 {
        font-size: 25px;
        font-weight: 800;
        margin: 0 0 3px;
        color: var(--dnd-ink)
    }

    .dnd-analytics .dash-head p {
        font-size: 13px;
        color: var(--dnd-muted);
        margin: 0
    }

    .dnd-analytics .dash-action {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #241408;
        color: #fff !important;
        text-decoration: none;
        border-radius: 12px;
        padding: 12px 18px;
        font-weight: 700;
        font-size: 13px
    }

    .dnd-analytics .dash-action:hover {
        background: #4b2a13
    }

    .dnd-analytics .dash-metrics {
        display: grid;
        grid-template-columns:repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 18px
    }

    .dnd-analytics .metric-card, .dnd-analytics .dash-panel {
        background: #fff;
        border: 1px solid var(--dnd-border);
        border-radius: 17px;
        box-shadow: 0 7px 20px rgba(91, 54, 17, .045)
    }

    .dnd-analytics .metric-card {
        padding: 18px 19px;
        border-top: 4px solid var(--dnd-orange);
        min-width: 0
    }

    .dnd-analytics .metric-card small {
        display: block;
        color: var(--dnd-muted);
        font-size: 13px;
        margin-bottom: 6px
    }

    .dnd-analytics .metric-card strong {
        display: block;
        color: var(--dnd-ink);
        font-size: 27px;
        line-height: 1.2;
        font-weight: 850;
        overflow-wrap: anywhere
    }

    .dnd-analytics .metric-card span {
        display: block;
        color: #176b3b;
        font-size: 11px;
        margin-top: 5px
    }

    .dnd-analytics .metric-card span.warn {
        color: #c82323
    }

    .dnd-analytics .dash-grid {
        display: grid;
        grid-template-columns:minmax(0, 2.1fr) minmax(280px, 1.1fr);
        gap: 16px;
        margin-bottom: 17px
    }

    .dnd-analytics .dash-panel {
        padding: 18px;
        min-width: 0
    }

    .dnd-analytics .dash-panel h2 {
        font-size: 15px;
        font-weight: 800;
        color: var(--dnd-ink);
        margin: 0 0 14px
    }

    .dnd-analytics .chart-box {
        height: 255px;
        position: relative
    }

    .dnd-analytics .donut-box {
        height: 190px;
        position: relative;
        max-width: 300px;
        margin: 0 auto 10px
    }

    .dnd-analytics .legend-list {
        display: grid;
        gap: 8px;
        margin-top: 8px
    }

    .dnd-analytics .legend-row {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 12px
    }

    .dnd-analytics .legend-dot {
        width: 9px;
        height: 9px;
        border-radius: 3px;
        background: var(--dnd-orange);
        flex: 0 0 auto
    }

    .dnd-analytics .legend-row strong {
        margin-left: auto
    }

    .dnd-analytics .dash-lower {
        display: grid;
        grid-template-columns:minmax(0, 1fr) minmax(0, 1fr);
        gap: 16px;
        margin-bottom: 17px
    }

    .dnd-analytics .rank-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 15px 0;
        font-size: 12px
    }

    .dnd-analytics .rank-row .rank-name {
        width: 105px;
        flex: 0 0 105px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap
    }

    .dnd-analytics .rank-track {
        height: 13px;
        background: #fff0df;
        border-radius: 20px;
        overflow: hidden;
        flex: 1
    }

    .dnd-analytics .rank-fill {
        height: 100%;
        background: var(--dnd-orange);
        border-radius: 20px
    }

    .dnd-analytics .rank-value {
        font-weight: 800;
        min-width: 20px;
        text-align: right
    }

    .dnd-analytics .week-chart {
        height: 190px;
        display: flex;
        align-items: flex-end;
        justify-content: space-around;
        gap: 12px;
        padding: 8px 5px 0
    }

    .dnd-analytics .week-column {
        height: 100%;
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        align-items: center;
        gap: 6px;
        min-width: 0
    }

    .dnd-analytics .week-bar {
        width: min(28px, 65%);
        height: var(--bar-height);
        background: linear-gradient(to top, #ff8400 0 72%, #ffd0a0 72% 100%);
        border-radius: 6px 6px 0 0;
        min-height: 3px
    }

    .dnd-analytics .week-column small {
        font-size: 11px;
        color: #725f50
    }

    .dnd-analytics .week-note {
        font-size: 11px;
        color: var(--dnd-muted);
        margin: 8px 0 0
    }

    .dnd-analytics .table-scroll {
        overflow-x: auto
    }

    .dnd-analytics table {
        width: 100%;
        border-collapse: collapse;
        min-width: 640px
    }

    .dnd-analytics th {
        text-align: left;
        color: #78685b;
        font-size: 11px;
        padding: 9px 8px;
        border-bottom: 1px solid var(--dnd-border);
        font-weight: 800
    }

    .dnd-analytics td {
        font-size: 12px;
        padding: 11px 8px;
        border-bottom: 1px solid #f5e9de
    }

    .dnd-analytics tr:last-child td {
        border-bottom: 0
    }

    .dnd-analytics .status {
        font-size: 11px;
        font-weight: 750;
        color: #176b3b
    }

    .dnd-analytics .status.late {
        color: #c82323
    }

    .dnd-analytics .empty-state {
        font-size: 12px;
        color: var(--dnd-muted);
        text-align: center;
        padding: 24px 10px
    }

    @media (max-width: 1100px) {
        .dnd-analytics .dash-metrics {
            grid-template-columns:repeat(2, minmax(0, 1fr))
        }

        .dnd-analytics .dash-grid {
            grid-template-columns:minmax(0, 1.5fr) minmax(250px, 1fr)
        }
    }

    @media (max-width: 850px) {
        .dnd-analytics .dash-grid, .dnd-analytics .dash-lower {
            grid-template-columns:1fr
        }

        .page-content {
            padding: 16px !important
        }
    }

    @media (max-width: 560px) {
        .dnd-analytics .dash-head {
            align-items: flex-start;
            flex-direction: column
        }

        .dnd-analytics .dash-head h1 {
            font-size: 22px
        }

        .dnd-analytics .dash-metrics {
            gap: 10px
        }

        .dnd-analytics .metric-card {
            padding: 14px
        }

        .dnd-analytics .metric-card strong {
            font-size: 22px
        }

        .dnd-analytics .dash-panel {
            padding: 14px
        }

        .dnd-analytics .chart-box {
            height: 220px
        }
    }
</style>

<div class="dnd-analytics">
    <header class="dash-head">
        <div>
            <h1>{{ $pageTitle }}</h1>
            <p>Data operasional · {{ now()->translatedFormat('l, d F Y') }}</p>
        </div>
        @if(!$isWarehouse && \Illuminate\Support\Facades\Route::has($createRoute))
            <a class="dash-action" href="{{ route($createRoute) }}"><i class="bx bx-plus"></i> Sewa Baru</a>
        @endif
    </header>

    <section class="dash-metrics">
        <article class="metric-card">
            <small>Pendapatan {{ now()->translatedFormat('F') }}</small><strong>{{ $currency($monthIncome) }}</strong><span>Uang masuk tercatat bulan ini</span>
        </article>
        <article class="metric-card"><small>Sewa
                aktif</small><strong>{{ number_format($activeRentals,0,',','.') }}</strong><span>Transaksi sedang berjalan</span>
        </article>
        <article class="metric-card"><small>Utilisasi alat</small><strong>{{ $utilizationRate }}%</strong><span>{{ number_format($activeRentals,0,',','.') }} sewa aktif · {{ number_format($inventoryTotal,0,',','.') }} unit alat</span>
        </article>
        <article class="metric-card"><small>Tagihan belum
                dibayar</small><strong>{{ $currency($unpaidTotal) }}</strong><span class="warn">{{ number_format($lateRentals,0,',','.') }} sewa terlambat</span>
        </article>
    </section>

    <section class="dash-grid">
        <article class="dash-panel">
            <h2>Tren pendapatan (juta Rp)</h2>
            <div class="chart-box">
                <canvas id="dndRevenueChart" aria-label="Grafik tren pendapatan bulanan"></canvas>
            </div>
        </article>
        <article class="dash-panel">
            <h2>Pendapatan per alat</h2>
            <div class="donut-box">
                <canvas id="dndItemRevenueChart" aria-label="Grafik pendapatan berdasarkan alat"></canvas>
            </div>
            <div class="legend-list">
                @forelse($revenueByItem as $index => $row)
                    <div class="legend-row">
                        <span class="legend-dot" style="background:{{ ['#ff8400','#241408','#a64b00','#ffd0a0'][$index % 4] }}"></span>
                        <span>{{ $row->name }}</span>
                        <strong>{{ $currency($row->revenue) }}</strong>
                    </div>
                @empty
                    <div class="empty-state">Belum ada data pendapatan per alat.</div>
                @endforelse
            </div>
        </article>
    </section>

    <section class="dash-lower">
        <article class="dash-panel">
            <h2>Alat paling sering disewa (kali)</h2>
            @forelse($topItems as $row)
                <div class="rank-row">
                    <span class="rank-name" title="{{ $row->name }}">{{ $row->name }}</span>
                    <div class="rank-track">
                        <div class="rank-fill" style="width:{{ min(100,($row->rental_count / $topMax) * 100) }}%"></div>
                    </div>
                    <span class="rank-value">{{ $row->rental_count }}</span>
                </div>
            @empty
                <div class="empty-state">Belum ada data penyewaan alat.</div>
            @endforelse
        </article>
        <article class="dash-panel">
            <h2>Aktivitas unit minggu ini</h2>
            <div class="week-chart">
                @foreach($weeklyActivity as $index => $count)
                    <div class="week-column">
                        <div class="week-bar" style="--bar-height:{{ max(3,($count / $weeklyMax) * 88) }}%"></div>
                        <small>{{ $weekdayLabels[$index] }}</small></div>
                @endforeach
            </div>
            <p class="week-note">Jumlah transaksi berdasarkan tanggal mulai sewa.</p>
        </article>
    </section>

    <section class="dash-panel">
        <h2>Pengembalian yang perlu dipantau</h2>
        <div class="table-scroll">
            <table id="example">
                <thead>
                <tr>
                    <th>Penyewa</th>
                    <th>Alat</th>
                    <th>Kembali</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse($returnWatch as $row)
                    @php
                        $customerName = $row->name_company ?: optional($row->cust)->name ?: 'Pelanggan';
                        $itemName = optional($row->item)->name ?: ($row->access?->pluck('name')->filter()->join(', ') ?: 'Alat rental');
                        $isLate = $row->date_end && \Carbon\Carbon::parse($row->date_end)->isPast();
                    @endphp
                    <tr>
                        <td>{{ $customerName }}</td>
                        <td>{{ $itemName }}</td>
                        <td>{{ $row->date_end ? \Carbon\Carbon::parse($row->date_end)->translatedFormat('d M') : '-' }}</td>
                        <td><span
                                class="status {{ $isLate ? 'late' : '' }}">{{ $isLate ? 'Terlambat' : 'Aktif' }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty-state">Belum ada jadwal pengembalian dalam 14 hari ke depan.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

@push('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Chart === 'undefined') return;
            const revenueCanvas = document.getElementById('dndRevenueChart');
            if (revenueCanvas) {
                new Chart(revenueCanvas, {
                    type: 'line',
                    data: {
                        labels: @json($monthLabels),
                        datasets: [{
                            label: 'Pendapatan',
                            data: @json($monthlyRevenueMillions),
                            borderColor: '#ff8400',
                            backgroundColor: 'rgba(255,132,0,.18)',
                            borderWidth: 3,
                            pointRadius: 4,
                            pointBackgroundColor: '#fff',
                            pointBorderColor: '#c96500',
                            pointBorderWidth: 2,
                            fill: true,
                            tension: .32
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {display: false},
                            tooltip: {callbacks: {label: (ctx) => 'Rp' + new Intl.NumberFormat('id-ID').format(ctx.raw * 1000000)}}
                        },
                        scales: {
                            y: {beginAtZero: true, grid: {color: '#f2e7dd'}, ticks: {callback: (value) => value}},
                            x: {grid: {display: false}}
                        }
                    }
                });
            }
            const donutCanvas = document.getElementById('dndItemRevenueChart');
            if (donutCanvas) {
                new Chart(donutCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: @json($revenueNames),
                        datasets: [{
                            data: @json($revenueValues),
                            backgroundColor: ['#ff8400', '#241408', '#a64b00', '#ffd0a0'],
                            borderWidth: 0,
                            hoverOffset: 5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '62%',
                        plugins: {legend: {display: false}}
                    }
                });
            }
        });
    </script>
@endpush

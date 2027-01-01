<?php

namespace App\\Support;

use App\\Models\\Item;
use App\\Models\\Rental;
use Carbon\\Carbon;
use Illuminate\\Support\\Facades\\DB;

class DashboardAnalytics
{
    public static function make(): array
    {
        $now = now();
        $monthRows = Rental::query()
            ->selectRaw('MONTH(tgl_inv) as month_number, SUM(COALESCE(nominal_in, 0)) as revenue')
            ->whereYear('tgl_inv', $now->year)
            ->groupByRaw('MONTH(tgl_inv)')
            ->pluck('revenue', 'month_number');

        $monthlyRevenue = collect(range(1, 12))->map(fn ($month) => (int) ($monthRows[$month] ?? 0))->all();

        $topItems = Rental::query()
            ->join('items', 'items.id', '=', 'rentals.item_id')
            ->whereNotNull('rentals.item_id')
            ->whereRaw("CAST(rentals.item_id AS CHAR) REGEXP '^[0-9]+$'")
            ->select('items.name', DB::raw('COUNT(rentals.id) as rental_count'))
            ->groupBy('items.id', 'items.name')
            ->orderByDesc('rental_count')
            ->limit(5)
            ->get();

        $revenueByItem = Rental::query()
            ->join('items', 'items.id', '=', 'rentals.item_id')
            ->whereNotNull('rentals.item_id')
            ->whereRaw("CAST(rentals.item_id AS CHAR) REGEXP '^[0-9]+$'")
            ->select('items.name', DB::raw('SUM(COALESCE(rentals.nominal_in, 0)) as revenue'))
            ->groupBy('items.id', 'items.name')
            ->orderByDesc('revenue')
            ->limit(4)
            ->get();

        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $now->copy()->endOfWeek(Carbon::SUNDAY);
        $weekRows = Rental::query()
            ->selectRaw('DAYOFWEEK(date_start) as weekday_number, COUNT(*) as total')
            ->whereBetween('date_start', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->groupByRaw('DAYOFWEEK(date_start)')
            ->pluck('total', 'weekday_number');
        $weeklyActivity = collect([2, 3, 4, 5, 6, 7, 1])->map(fn ($day) => (int) ($weekRows[$day] ?? 0))->all();

        $inventoryTotal = Item::where('status', '!=', 3)->count();
        $activeRentals = Rental::where('status', 1)->count();
        $unpaidTotal = (int) Rental::where('nominal_out', '>', 0)->sum('nominal_out');
        $lateRentals = Rental::where('status', 1)->whereDate('date_end', '<', $now->toDateString())->count();

        $returnWatch = Rental::with(['item', 'cust', 'access'])
            ->where('status', 1)
            ->whereDate('date_end', '<=', $now->copy()->addDays(14)->toDateString())
            ->orderBy('date_end')
            ->limit(8)
            ->get();

        return [
            'monthlyRevenue' => $monthlyRevenue,
            'topItems' => $topItems,
            'revenueByItem' => $revenueByItem,
            'weeklyActivity' => $weeklyActivity,
            'inventoryTotal' => $inventoryTotal,
            'activeRentals' => $activeRentals,
            'unpaidTotal' => $unpaidTotal,
            'lateRentals' => $lateRentals,
            'returnWatch' => $returnWatch,
            'monthlyRevenueTotal' => array_sum($monthlyRevenue),
            'utilizationRate' => $inventoryTotal > 0 ? min(100, (int) round(($activeRentals / $inventoryTotal) * 100)) : 0,
        ];
    }
}

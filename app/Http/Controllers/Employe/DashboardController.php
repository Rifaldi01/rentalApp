<?php

namespace App\\Http\\Controllers\\Employe;

use App\\Http\\Controllers\\Controller;
use App\\Models\\Category;
use App\\Models\\Customer;
use App\\Models\\Item;
use App\\Models\\Rental;
use Carbon\\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $activeRentals = Rental::with('cust')->where('status', 1)->get();

        $itemIdsForRentals = $activeRentals->flatMap(function ($rental) {
            $ids = json_decode($rental->item_id, true);
            return is_array($ids) ? $ids : (is_numeric($rental->item_id) ? [$rental->item_id] : []);
        })->filter()->unique()->values();

        $items = Item::with('cat')->whereIn('id', $itemIdsForRentals)->get()->keyBy('id');

        $formatRental = function ($rental) use ($items) {
            $ids = json_decode($rental->item_id, true);
            $ids = is_array($ids) ? $ids : (is_numeric($rental->item_id) ? [$rental->item_id] : []);
            $rental->dashboard_item_names = collect($ids)->map(fn ($id) => optional($items->get($id))->name)->filter()->join(', ');
            $rental->dashboard_customer = $rental->name_company ?: optional($rental->cust)->name ?: 'Pelanggan';
            return $rental;
        };

        $outgoingToday = $activeRentals->filter(fn ($r) => $r->date_start && Carbon::parse($r->date_start)->isSameDay($today))
            ->map($formatRental)->values();

        $incomingToday = $activeRentals->filter(fn ($r) => $r->date_end && Carbon::parse($r->date_end)->lte($today->copy()->endOfDay()))
            ->sortBy('date_end')->map($formatRental)->values();

        $readyItems = Item::where('status', 0)->count();
        $serviceItems = Item::where('status', 1)->count();
        $inventoryItems = Item::whereNotIn('status', [3])->count();
        $recheckItems = Item::where('status', 2)->count();

        $monthlyMovement = [];
        $monthLabels = ['Agu', 'Sep', 'Okt', 'Nov', 'Des', 'Jan'];
        for ($offset = 5; $offset >= 0; $offset--) {
            $month = $today->copy()->subMonths($offset);
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();
            $monthlyMovement[] = [
                'label' => $monthLabels[5 - $offset] ?? $month->translatedFormat('M'),
                'out' => Rental::where('status', 1)->whereBetween('date_start', [$start, $end])->count(),
                'in' => Rental::whereIn('status', [0, 1])->whereBetween('date_end', [$start, $end])->count(),
            ];
        }

        $conditionTotal = max(1, $readyItems + $recheckItems + $serviceItems);
        $conditionStats = [
            ['label' => 'Baik', 'count' => $readyItems, 'percent' => (int) round($readyItems / $conditionTotal * 100)],
            ['label' => 'Cek ulang', 'count' => $recheckItems, 'percent' => (int) round($recheckItems / $conditionTotal * 100)],
            ['label' => 'Dalam servis', 'count' => $serviceItems, 'percent' => (int) round($serviceItems / $conditionTotal * 100)],
        ];

        $rentedIds = $activeRentals->flatMap(function ($rental) {
            $ids = json_decode($rental->item_id, true);
            return is_array($ids) ? $ids : (is_numeric($rental->item_id) ? [$rental->item_id] : []);
        })->map(fn ($id) => (string) $id)->unique();

        $rentedByCategory = Category::query()->get()->map(function ($category) use ($items, $rentedIds) {
            $categoryItems = $items->where('cat_id', $category->id);
            $total = Item::where('cat_id', $category->id)->whereNotIn('status', [3])->count();
            $rented = $categoryItems->filter(fn ($item) => $rentedIds->contains((string) $item->id))->count();
            return ['name' => $category->name, 'total' => $total, 'rented' => $rented, 'percent' => $total > 0 ? (int) round($rented / $total * 100) : 0];
        })->filter(fn ($row) => $row['total'] > 0)->values();

        return view('employe.index', compact(
            'readyItems', 'serviceItems', 'inventoryItems', 'recheckItems',
            'outgoingToday', 'incomingToday', 'monthlyMovement', 'conditionStats',
            'rentedByCategory'
        ));
    }
}

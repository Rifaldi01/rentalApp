<?php

namespace App\Http\Controllers\Employe;

use App\Http\Controllers\Controller;
use App\Models\Accessories;
use App\Models\AccessoriesCategory;
use App\Models\Category;
use App\Models\Item;
use App\Models\Maintenance;
use App\Models\MaintenanceAccessories;
use App\Models\Rental;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        // Inventaris alat berserial: status 0 tersedia, 1 maintenance, 3 terjual.
        $totalItems = Item::count();
        $availableItems = Item::where('status', 0)->count();
        $maintenanceItems = Item::where('status', 1)->count();
        $otherStatusItems = Item::whereNotIn('status', [0, 1, 3])->count();

        // Accessories menggunakan kuantitas stok, bukan jumlah baris.
        $accessoryStockAvailable = (int) Accessories::sum('stok');
        $accessoryRented = (int) AccessoriesCategory::where('status_acces', 1)->sum('accessories_quantity');
        $accessoryMaintenance = (int) MaintenanceAccessories::where('status', 0)->sum('qty');

        $activeRentals = Rental::with(['cust', 'item'])
            ->where('status', 1)
            ->orderBy('date_end')
            ->get();

        $formatRental = function ($rental) {
            $rental->dashboard_customer = $rental->name_company ?: optional($rental->cust)->name ?: 'Pelanggan';
            $rental->dashboard_item_name = optional($rental->item)->name ?: 'Alat tidak tersedia';
            return $rental;
        };

        $outgoingToday = Rental::with(['cust', 'item'])
            ->where('status', 1)
            ->whereDate('date_start', $today)
            ->orderBy('date_start')
            ->get()
            ->map($formatRental);

        $dueRentals = $activeRentals
            ->filter(fn ($rental) => $rental->date_end && Carbon::parse($rental->date_end)->lte($today->copy()->endOfDay()))
            ->map($formatRental)
            ->values();

        $upcomingReturns = $activeRentals
            ->filter(fn ($rental) => $rental->date_end && Carbon::parse($rental->date_end)->gt($today->copy()->endOfDay())
                && Carbon::parse($rental->date_end)->lte($today->copy()->addDays(7)->endOfDay()))
            ->map($formatRental)
            ->values();

        $accessoryDueRows = AccessoriesCategory::with(['accessory', 'rental.cust'])
            ->where('status_acces', 1)
            ->whereHas('rental', function ($query) use ($today) {
                $query->where('status', 1)->whereDate('date_end', '<=', $today);
            })
            ->get();

        $activeRentalCount = $activeRentals->count();
        $overdueRentalCount = $activeRentals->filter(fn ($rental) => $rental->date_end && Carbon::parse($rental->date_end)->lt($today))->count();

        $monthlyMovement = collect(range(5, 0))->map(function ($monthsAgo) use ($today) {
            $month = $today->copy()->subMonths($monthsAgo);
            return [
                'label' => $month->translatedFormat('M'),
                'out' => Rental::where('status', 1)->whereYear('date_start', $month->year)->whereMonth('date_start', $month->month)->count(),
                'returned' => Rental::where('status', 0)->whereYear('date_end', $month->year)->whereMonth('date_end', $month->month)->count(),
            ];
        });

        $categoryUtilization = Category::query()->get()->map(function ($category) {
            $total = Item::where('cat_id', $category->id)->where('status', '!=', 3)->count();
            $rented = Rental::where('status', 1)->where('item_id', function ($query) use ($category) {
                $query->select('id')->from('items')->where('cat_id', $category->id)->limit(1);
            })->count();

            $rented = Item::where('cat_id', $category->id)
                ->whereIn('id', Rental::where('status', 1)->select('item_id'))
                ->count();

            return [
                'name' => $category->name,
                'total' => $total,
                'rented' => $rented,
                'available' => max(0, $total - $rented),
                'percent' => $total > 0 ? min(100, (int) round($rented / $total * 100)) : 0,
            ];
        })->filter(fn ($row) => $row['total'] > 0)->values();

        $lowStockAccessories = Accessories::query()
            ->where('stok', '<=', 5)
            ->orderBy('stok')
            ->limit(6)
            ->get();

        $activeAccessoryRentals = AccessoriesCategory::with(['accessory', 'rental.cust'])
            ->where('status_acces', 1)
            ->whereHas('rental', fn ($query) => $query->where('status', 1))
            ->orderByDesc('rental_id')
            ->limit(6)
            ->get();

        $openItemMaintenance = Maintenance::with('item')
            ->where('status', 0)
            ->latest()
            ->limit(5)
            ->get();

        $openAccessoryMaintenance = MaintenanceAccessories::with('accessories')
            ->where('status', 0)
            ->latest()
            ->limit(5)
            ->get();

        return view('employe.index', compact(
            'totalItems', 'availableItems', 'maintenanceItems', 'otherStatusItems',
            'accessoryStockAvailable', 'accessoryRented', 'accessoryMaintenance',
            'activeRentalCount', 'overdueRentalCount', 'outgoingToday', 'dueRentals',
            'upcomingReturns', 'accessoryDueRows', 'monthlyMovement', 'categoryUtilization',
            'lowStockAccessories', 'activeAccessoryRentals', 'openItemMaintenance',
            'openAccessoryMaintenance'
        ));
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Debts;
use App\Models\Rental;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index()
    {
        $currentYear = now()->year;
        $currentMonth = now()->month;

        $report = Rental::whereYear('rentals.created_at', $currentYear)
            ->whereMonth('rentals.created_at', $currentMonth)
            ->with(['debt.bank', 'debt'])
            ->leftJoin('accessories_categories as a', 'a.rental_id', '=', 'rentals.id')
            ->leftJoin('accessories as b', 'a.accessories_id', '=', 'b.id')
            ->select(
                'rentals.id',
                'rentals.customer_id',
                'rentals.item_id',
                'rentals.name_company',
                'rentals.addres_company',
                'rentals.phone_company',
                'rentals.no_po',
                'rentals.date_start',
                'rentals.date_end',
                'rentals.status',
                'rentals.nominal_in',
                'rentals.nominal_out',
                'rentals.diskon',
                'rentals.ongkir',
                'rentals.fee',
                'a.rental_id',
                'rentals.created_at',
                'rentals.no_inv',
                'rentals.date_pays',
                'rentals.tgl_inv',
                'rentals.total_invoice',
                DB::raw('GROUP_CONCAT(DISTINCT b.name) as access'),
                DB::raw('rentals.nominal_in - rentals.diskon as total'),
                DB::raw('(rentals.nominal_in + rentals.nominal_out) as total_nominal')
            )
            ->groupBy(
                'rentals.id',
                'rentals.customer_id',
                'rentals.item_id',
                'rentals.name_company',
                'rentals.addres_company',
                'rentals.phone_company',
                'rentals.no_po',
                'rentals.date_start',
                'rentals.date_end',
                'rentals.status',
                'rentals.nominal_in',
                'rentals.nominal_out',
                'rentals.diskon',
                'rentals.ongkir',
                'rentals.fee',
                'a.rental_id',
                'rentals.created_at',
                'rentals.no_inv',
                'rentals.date_pays',
                'rentals.tgl_inv',
                'rentals.total_invoice'
            )
            ->orderBy('rentals.created_at', 'asc')
            ->get();

        // Perhitungan total rental
        $totaldiskon = $report->sum('diskon');
        $totalin = $report->sum('nominal_in');

        $totalincome = $report->sum(function ($item) {
            return $item->nominal_in - $item->diskon;
        });

        $totaloutside = $report->sum('nominal_out');

        // Data cicilan bulan berjalan
        $cicilan = Debts::whereYear('date_pay', $currentYear)
            ->whereMonth('date_pay', $currentMonth)
            ->with(['rental.cust', 'rental.item', 'bank'])
            ->get();

        $total = $cicilan->groupBy('id')->map(function ($group) {
            return $group->sum(function ($item) {
                $rental = $item->rental;

                if (!$rental) {
                    return 0;
                }

                $diskon = $rental->diskon ?? 0;
                $ppn = $rental->ppn ?? 0;
                $biayaganti = $rental->biaya_ganti ?? 0;

                return ($rental->total_invoice ?? 0) - $ppn - $diskon - $biayaganti;
            });
        });

        $uangmasuk = $cicilan->sum('pay_debts');

        $sisa = $cicilan->groupBy('id')->map(function ($group) {
            return $group->sum(function ($item) {
                $rental = $item->rental;

                if (!$rental) {
                    return 0;
                }

                return ($rental->total_invoice ?? 0)
                    + ($rental->ppn ?? 0)
                    - ($rental->nominal_in ?? 0)
                    - ($rental->diskon ?? 0);
            });
        });

        $totalfee = $cicilan
            ->groupBy('rental_id')
            ->sum(function ($items) {
                return $items->first()->rental->fee ?? 0;
            });

        $totalganti = $cicilan
            ->groupBy('rental_id')
            ->sum(function ($items) {
                return $items->first()->rental->biaya_ganti ?? 0;
            });

        $diskon = $cicilan->sum(function ($item) {
            return $item->rental->diskon ?? 0;
        });

        $totalppn = $cicilan->sum(function ($item) {
            return $item->rental->ppn ?? 0;
        });

        $sisabayar = $cicilan->sum(function ($item) {
            return $item->rental->nominal_out ?? 0;
        });

        $totalbersih = $cicilan->sum(function ($item) {
            return $item->pay_debts
                - ($item->rental->diskon ?? 0)
                - ($item->rental->fee ?? 0)
                - ($item->rental->biaya_ganti ?? 0)
                - ($item->rental->ppn?? 0);
        });

        return view('admin.report.index', compact(
            'totalppn',
            'sisabayar',
            'totalbersih',
            'totalfee',
            'diskon',
            'sisa',
            'totalin',
            'report',
            'totaldiskon',
            'totalincome',
            'totaloutside',
            'cicilan',
            'total',
            'uangmasuk',
            'totalganti'
        ));
    }
    private function calculateCicilan($cicilan)
    {
        $total = [];

        $grouped = $cicilan
            ->sortBy([['rental_id','asc'],['date_pay','asc']])
            ->groupBy('rental_id');

        foreach ($grouped as $rentalId => $items) {

            $first = true;

            foreach ($items as $item) {

                $ppn = 0;
                $fee = 0;
                $biayaganti = 0;

                if ($first) {
                    $ppn = $item->rental->ppn ?? 0;
                    $fee = $item->rental->fee ?? 0;
                    $biayaganti = $item->rental->biaya_ganti ?? 0;
                    $first = false;
                }

                $total[$item->id] = $item->pay_debts - $ppn - $fee - $biayaganti;
            }
        }

        return $total;
    }

    public function filter(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date|before_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date|before_or_equal:today',
        ], [
            'end_date.after_or_equal' => 'Tanggal Akhir Tidak Boleh Kurang Dari Tanggal Mulai',
            'start_date.before_or_equal' => 'Tanggal Mulai Harus Tanggal Sebelum Atau Sama Dengan Hari Ini',
            'end_date.before_or_equal' => 'Tanggal Akhir Harus Tanggal Sebelum Atau Sama Dengan Hari Ini',
        ]);

        // Parse the dates
        $start_date = Carbon::parse($request->start_date)->toDateTimeString();
        $end_date = Carbon::parse($request->end_date)->toDateTimeString();

        // Query the rentals with filters
        $report = Rental::with(['debt.bank', 'debt'])
            ->leftjoin('accessories_categories as a', 'a.rental_id', '=', 'rentals.id')
            ->leftjoin('accessories as b', 'a.accessories_id', '=', 'b.id')
            ->select(
                'rentals.id', 'rentals.customer_id', 'rentals.item_id', 'rentals.name_company',
                'rentals.addres_company', 'rentals.phone_company', 'rentals.no_po', 'rentals.date_start', 'fee',
                'rentals.date_end', 'rentals.status', 'nominal_in', 'nominal_out', 'diskon', 'a.rental_id', 'ongkir', 'rentals.created_at',
                'rentals.no_inv', 'rentals.tgl_inv', 'rentals.date_pays', 'rentals.total_invoice', 'tgl_inv',
                DB::raw('GROUP_CONCAT(DISTINCT b.name) as access'), // Diedit: Menambahkan DISTINCT untuk menghindari duplikasi nama accessories
                DB::raw('nominal_in - diskon  as total'),
                DB::raw('(nominal_in + nominal_out) as total_nominal')
            )
            ->groupBy(
                'rentals.id', 'rentals.customer_id', 'rentals.item_id', 'rentals.name_company', 'tgl_inv',
                'rentals.addres_company', 'rentals.phone_company', 'rentals.no_po', 'rentals.date_start', 'fee',
                'rentals.date_end', 'rentals.status', 'nominal_in', 'nominal_out', 'diskon', 'a.rental_id', 'ongkir',
                'rentals.created_at', 'rentals.no_inv', 'rentals.tgl_inv', 'rentals.date_pays', 'rentals.total_invoice',
            )
            ->whereBetween('rentals.created_at', [$start_date, $end_date])
            ->orderBy('rentals.created_at', 'asc')
            ->get();

        // Calculate totals
        $totaldiskon = $report->sum('diskon');

        $totalin = $report->sum('nominal_in');
        $totalincome = $report->sum(function ($item) {
            return $item->nominal_in - $item->diskon;
        });
        $totaloutside = $report->sum('nominal_out');
        $cicilan = Debts::with(['rental.cust', 'rental.item', 'bank'])
            ->get();
        $total = $this->calculateCicilan($cicilan);

        $uangmasuk = $cicilan->sum('pay_debts');
        $sisa = $cicilan->groupBy('id')->map(function ($group) {
            return $group->sum(function ($item) {
                $rental = $item->rental;

                if (!$rental) return 0;

                return ($rental->total_invoice ?? 0) + ($rental->ppn ?? 0) - ($rental->nominal_in ?? 0) - ($rental->diskon ?? 0);
            });
        });
        $diskon = $cicilan
            ->groupBy('rental_id')
            ->sum(function ($items) {
                return $items->first()->rental->diskon ?? 0;
            });
        $totalfee = $cicilan
            ->groupBy('rental_id')
            ->sum(function ($items) {
                return $items->first()->rental->fee ?? 0;
            });
        $totalganti = $cicilan
            ->groupBy('rental_id')
            ->sum(function ($items) {
                return $items->first()->rental->biaya_ganti ?? 0;
            });
        $sisabayar = $cicilan->sum(function ($item) {
            return $item->rental->nominal_out ?? 0;
        });
        $totalPay = $cicilan->sum('pay_debts');

        $totalPotongan = $cicilan
            ->groupBy('rental_id')
            ->sum(function ($items) {
                $rental = $items->first()->rental;
                return ($rental->ppn ?? 0) - ($rental->fee ?? 0);
            });

        $totalbersih = $cicilan->sum(function ($item) {
            return $item->pay_debts
                - ($item->rental->diskon ?? 0)
                - ($item->rental->fee ?? 0)
                - ($item->rental->biaya_ganti ?? 0)
                - ($item->rental->ppn?? 0);
        });
        $totalppn = $cicilan
            ->groupBy('rental_id')
            ->sum(function ($items) {
                return $items->first()->rental->ppn ?? 0;
            });

        // return $debt;
        return view('admin.report.index', compact('totalganti', 'totalppn', 'sisabayar', 'totalfee', 'totalbersih', 'diskon', 'sisa', 'totalin', 'report', 'totaldiskon', 'totalincome', 'totaloutside', 'cicilan', 'total', 'uangmasuk'));
    }

    public function filtercicilan(Request $request)
    {
        $request->validate([
            'tanggal_mulai' => 'required|date|before_or_equal:today',
            'tanggal_akhir' => 'required|date|after_or_equal:start_date|before_or_equal:today',
        ], [
            'tanggal_akhir.after_or_equal' => 'Tanggal Akhir Tidak Boleh Kurang Dari Tanggal Mulai',
            'tanggal_mulai.before_or_equal' => 'Tanggal Mulai Harus Tanggal Sebelum Atau Sama Dengan Hari Ini',
            'tanggal_akhir.before_or_equal' => 'Tanggal Akhir Harus Tanggal Sebelum Atau Sama Dengan Hari Ini',
        ]);

        // Parse the dates
        $tanggal_mulai = Carbon::parse($request->tanggal_mulai)->toDateTimeString();
        $tanggal_akhir = Carbon::parse($request->tanggal_akhir)->toDateTimeString();

        // Query the rentals with filters
        $report = Rental::with(['debt.bank', 'debt'])
            ->leftjoin('accessories_categories as a', 'a.rental_id', '=', 'rentals.id')
            ->leftjoin('accessories as b', 'a.accessories_id', '=', 'b.id')
            ->select(
                'rentals.id', 'rentals.customer_id', 'rentals.item_id', 'rentals.name_company',
                'rentals.addres_company', 'rentals.phone_company', 'rentals.no_po', 'rentals.date_start',
                'rentals.date_end', 'rentals.status', 'nominal_in', 'nominal_out', 'diskon', 'a.rental_id', 'ongkir', 'rentals.created_at',
                'rentals.no_inv', 'rentals.tgl_inv', 'rentals.date_pays', 'rentals.total_invoice', 'tgl_inv', 'fee',
                DB::raw('GROUP_CONCAT(DISTINCT b.name) as access'), // Diedit: Menambahkan DISTINCT untuk menghindari duplikasi nama accessories
                DB::raw('nominal_in - diskon  as total'),
                DB::raw('(nominal_in + nominal_out) as total_nominal')
            )
            ->groupBy(
                'rentals.id', 'rentals.customer_id', 'rentals.item_id', 'rentals.name_company',
                'rentals.addres_company', 'rentals.phone_company', 'rentals.no_po', 'rentals.date_start', 'fee',
                'rentals.date_end', 'rentals.status', 'nominal_in', 'nominal_out', 'diskon', 'a.rental_id', 'ongkir',
                'rentals.created_at', 'rentals.no_inv', 'rentals.tgl_inv', 'rentals.date_pays', 'rentals.total_invoice',
                'tgl_inv',
            )
            ->orderBy('rentals.created_at', 'asc')
            ->get();

        // Calculate totals
        $totaldiskon = $report->sum('diskon');

        $totalin = $report->sum('nominal_in');
        $totalincome = $report->sum(function ($item) {
            return $item->nominal_in - $item->diskon;
        });
        $totaloutside = $report->sum('nominal_out');
        $cicilan = Debts::with(['rental.cust', 'rental.item', 'bank'])
            ->whereBetween('date_pay', [$tanggal_mulai, $tanggal_akhir])
            ->orderBy('date_pay', 'asc')
            ->get();
        $total = $this->calculateCicilan($cicilan);

        $uangmasuk = $cicilan->sum('pay_debts');
        $sisa = $cicilan->groupBy('id')->map(function ($group) {
            return $group->sum(function ($item) {
                return $item->rental->total_invoice + $item->rental->ppn - $item->rental->nominal_in - $item->rental->diskon;
            });
        });
        $diskon = $cicilan
            ->groupBy('rental_id')
            ->sum(function ($items) {
                return $items->first()->rental->diskon ?? 0;
            });
        $totalfee = $cicilan
            ->groupBy('rental_id')
            ->sum(function ($items) {
                return $items->first()->rental->fee ?? 0;
            });
        $totalganti = $cicilan
            ->groupBy('rental_id')
            ->sum(function ($items) {
                return $items->first()->rental->biaya_ganti ?? 0;
            });
        $sisabayar = $cicilan->sum(function ($item) {
            return $item->rental->nominal_out ?? 0;
        });
        $totalPay = $cicilan->sum('pay_debts');

        $totalPotongan = $cicilan
            ->groupBy('rental_id')
            ->sum(function ($items) {
                $rental = $items->first()->rental;
                return ($rental->ppn ?? 0) + ($rental->fee ?? 0);
            });

        $totalbersih = $cicilan->sum(function ($item) {
            return $item->pay_debts
                - ($item->rental->diskon ?? 0)
                - ($item->rental->fee ?? 0)
                - ($item->rental->biaya_ganti ?? 0)
                - ($item->rental->ppn?? 0);
        });
        $totalppn = $cicilan
            ->groupBy('rental_id')
            ->sum(function ($items) {
                return $items->first()->rental->ppn ?? 0;
            });

        // return $debt;
        return view('admin.report.index', compact([
            'totalppn',
            'sisabayar',
            'totalbersih',
            'diskon',
            'sisa',
            'totalin',
            'totalfee',
            'report',
            'totaldiskon',
            'totalincome',
            'totaloutside',
            'cicilan',
            'total',
            'uangmasuk',
            'totalganti'
        ]));
    }
}


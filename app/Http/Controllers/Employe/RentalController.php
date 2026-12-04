<?php

namespace App\Http\Controllers\Employe;

use App\Http\Controllers\Controller;
use App\Models\Accessories;
use App\Models\AccessoriesCategory;
use App\Models\Item;
use App\Models\Rental;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RentalController extends Controller
{
    public function index()
    {
        $rentals = Rental::with('problems')->get();
        return view('employe.rental.index', compact('rentals'));
    }

    public function approveRental($id)
    {
        DB::beginTransaction();

        try {
            $rental = Rental::findOrFail($id);

            if ($rental->status != 3) {
                return redirect()->back()->withErrors(['message' => 'Rental ini sudah diproses atau tidak valid untuk approval.']);
            }

            // Update status rental menjadi disetujui gudang
            $rental->status = 1; // 4 = Disetujui Gudang
            $rental->save();

            DB::commit();
            return redirect()->route('employe.rental')->withSuccess('Rental berhasil disetujui oleh gudang.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['message' => 'Terjadi kesalahan saat menyetujui rental: ' . $e->getMessage()]);
        }
    }

    /**
     * Menolak rental oleh gudang (jika tidak disetujui).
     */

    public function finis($id)
    {
        try {

            DB::transaction(function () use ($id) {

                $rental = Rental::where('id', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                /*
                |--------------------------------------------------------------------------
                | KEMBALIKAN ITEM
                |--------------------------------------------------------------------------
                */
                $itemIds = json_decode(
                    $rental->item_id ?? '[]',
                    true
                ) ?? [];

                $returnedItems = json_decode(
                    $rental->returned_item_id ?? '[]',
                    true
                ) ?? [];

                foreach ($itemIds as $itemId) {

                    $itemIdString = (string) $itemId;

                    if (!in_array($itemIdString, $returnedItems, true)) {

                        $item = Item::where('id', $itemId)
                            ->lockForUpdate()
                            ->first();

                        if ($item) {
                            $item->status = 0;
                            $item->save();
                        }

                        $returnedItems[] = $itemIdString;
                    }
                }

                $rental->returned_item_id = json_encode(
                    array_values(array_unique($returnedItems))
                );

                /*
                |--------------------------------------------------------------------------
                | KEMBALIKAN ACCESSORIES YANG BELUM KEMBALI
                |--------------------------------------------------------------------------
                */
                $accessoriesCategories = AccessoriesCategory::where(
                    'rental_id',
                    $rental->id
                )
                    ->lockForUpdate()
                    ->get();

                foreach ($accessoriesCategories as $accesCat) {

                    $qtyBelumKembali = (int) $accesCat->accessories_quantity;

                    // Tidak ada sisa barang, jangan update stok lagi
                    if ($qtyBelumKembali <= 0) {
                        continue;
                    }

                    $accessories = Accessories::where(
                        'id',
                        $accesCat->accessories_id
                    )
                        ->lockForUpdate()
                        ->first();

                    if (!$accessories) {
                        throw new \Exception(
                            'Master accessories tidak ditemukan: '
                            . $accesCat->accessories_id
                        );
                    }

                    // Tambahkan stok sesuai sisa yang belum kembali
                    $accessories->stok =
                        (int) ($accessories->stok ?? 0) + $qtyBelumKembali;

                    $accessories->save();

                    // Catat jumlah yang telah dikembalikan
                    $accesCat->kembali =
                        (int) ($accesCat->kembali ?? 0) + $qtyBelumKembali;

                    // Sisa pinjaman menjadi nol
                    $accesCat->accessories_quantity = 0;
                    $accesCat->status_acces = 0;

                    $accesCat->save();
                }

                /*
                |--------------------------------------------------------------------------
                | SELESAIKAN RENTAL
                |--------------------------------------------------------------------------
                */
                $rental->status = 0;
                $rental->updated_at = now();
                $rental->save();
            });

            return back()->withSuccess(
                'Semua item dan accessories berhasil dikembalikan.'
            );

        } catch (\Throwable $e) {

            return back()->withErrors([
                'error' => $e->getMessage()
            ]);
        }
    }

    public function kembali(Request $request, $id)
    {
        try {
            DB::transaction(function () use ($request, $id) {

                // Kunci data rental agar tidak diproses bersamaan
                $rental = Rental::where('id', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $returnedItems = json_decode(
                    $rental->returned_item_id ?? '[]',
                    true
                ) ?? [];

                /*
                |--------------------------------------------------------------------------
                | PENGEMBALIAN ITEM
                |--------------------------------------------------------------------------
                */
                if ($request->has('items')) {

                    foreach ($request->items as $data) {

                        $item = Item::where('id', $data['id'])
                            ->lockForUpdate()
                            ->first();

                        if (!$item || !isset($data['status'])) {
                            continue;
                        }

                        $item->status = $data['status'];
                        $item->save();

                        $itemId = (string) $item->id;

                        if (!in_array($itemId, $returnedItems, true)) {
                            $returnedItems[] = $itemId;
                        }
                    }

                    $rental->returned_item_id = json_encode(
                        array_values(array_unique($returnedItems))
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | PENGEMBALIAN ACCESSORIES
                |--------------------------------------------------------------------------
                */
                if ($request->has('accessories')) {

                    foreach ($request->accessories as $data) {

                        $jumlahKembali = (int) ($data['kembali'] ?? 0);

                        if ($jumlahKembali <= 0) {
                            continue;
                        }

                        // Ambil baris accessories_categories berdasarkan ID
                        $accesCat = AccessoriesCategory::where(
                            'id',
                            $data['id']
                        )
                            ->where('rental_id', $rental->id)
                            ->lockForUpdate()
                            ->first();

                        if (!$accesCat) {
                            throw new \Exception(
                                'Data accessories rental tidak ditemukan.'
                            );
                        }

                        // Jumlah yang masih dipinjam
                        $qtyDipinjam = (int) $accesCat->accessories_quantity;

                        // Validasi jumlah pengembalian
                        if ($jumlahKembali > $qtyDipinjam) {
                            throw new \Exception(
                                'Jumlah pengembalian melebihi jumlah accessories yang masih dipinjam: '
                                . ($accesCat->accessories_id)
                            );
                        }

                        // Ambil data stok accessories dan kunci barisnya
                        $acces = Accessories::where(
                            'id',
                            $accesCat->accessories_id
                        )
                            ->lockForUpdate()
                            ->first();

                        if (!$acces) {
                            throw new \Exception(
                                'Data master accessories tidak ditemukan.'
                            );
                        }

                        /*
                         * UPDATE JUMLAH PENGEMBALIAN
                         */
                        $accesCat->kembali =
                            (int) ($accesCat->kembali ?? 0)
                            + $jumlahKembali;

                        /*
                         * KURANGI JUMLAH YANG MASIH DIPINJAM
                         */
                        $accesCat->accessories_quantity =
                            $qtyDipinjam - $jumlahKembali;

                        /*
                         * UPDATE STATUS
                         */
                        if ($accesCat->accessories_quantity == 0) {
                            $accesCat->status_acces = 0;
                        }

                        $accesCat->save();

                        /*
                         * TAMBAHKAN STOK MASTER
                         */
                        $acces->stok =
                            (int) ($acces->stok ?? 0) + $jumlahKembali;

                        $acces->save();
                    }
                }

                $rental->save();
            });

            return back()->with(
                'success',
                'Data pengembalian berhasil diperbarui.'
            );

        } catch (\Throwable $e) {

            return back()->withErrors([
                'error' => $e->getMessage()
            ]);
        }
    }

    public function hsty(Request $request)
    {
        // Tahun dipilih user (jika ada)
        $tahun = $request->tahun ?? date('Y');

        // List tahun untuk dropdown
        $listTahun = Rental::selectRaw('YEAR(tgl_inv) as thn')
            ->groupBy('thn')
            ->orderBy('thn', 'DESC')
            ->get();

        $rentals = Rental::leftJoin('accessories_categories as a', 'a.rental_id', '=', 'rentals.id')
            ->leftJoin('accessories as b', 'a.accessories_id', '=', 'b.id')
            ->select(
                'rentals.id', 'rentals.customer_id', 'rentals.item_id', 'rentals.name_company',
                'rentals.addres_company', 'rentals.phone_company', 'rentals.no_po', 'rentals.date_start', 'date_pays',
                'rentals.date_end', 'rentals.status', 'a.rental_id', 'nominal_in', 'nominal_out', 'diskon', 'ongkir',
                'rentals.image', 'rentals.created_at', 'no_inv', 'rentals.deleted_at', 'rentals.keterangan_item',
                'rentals.keterangan_acces', 'rentals.fee', 'rentals.tgl_inv', 'rentals.updated_at',
                DB::raw('GROUP_CONCAT(b.name) as access')
            )
            ->whereYear('rentals.tgl_inv', $tahun)     // FILTER TAHUN PAKAI TANGGAL INVOICE
            ->groupBy(
                'rentals.id', 'rentals.customer_id', 'rentals.item_id', 'rentals.name_company',
                'rentals.addres_company', 'rentals.phone_company', 'rentals.no_po', 'rentals.date_start', 'date_pays',
                'rentals.date_end', 'rentals.status', 'a.rental_id', 'nominal_in', 'nominal_out', 'diskon', 'ongkir',
                'rentals.image', 'rentals.created_at', 'no_inv', 'rentals.deleted_at', 'rentals.keterangan_item',
                'rentals.keterangan_acces', 'rentals.fee', 'rentals.tgl_inv', 'rentals.updated_at',
            )
            ->orderBy('rentals.tgl_inv', 'DESC') // 🔥 URUTAN DARI INVOICE TERBARU → TERLAMA
            ->get();
        return view('employe.rental.history', compact('rentals','listTahun', 'tahun'));
    }
    public function finisRental($id)
    {
        $rental = Rental::findOrFail($id);
        $rental->status = 0;
        $rental->updated_at = now();
        $rental->save();

        return back()->withSuccess('Barang Telah Kembali Semua');
    }

}

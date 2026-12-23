<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Accessories;
use App\Models\AccessoriesCategory;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Problem;
use App\Models\Rental;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Intervention\Image\ImageManagerStatic;
use RealRashid\SweetAlert\Facades\Alert;

class RentalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $overdueRentals = Rental::where('date_end', '<', Carbon::now())
            ->where('status', 1)
            ->get();

        foreach ($overdueRentals as $rental) {
            $rental->status = 2;
            $rental->save();

            Problem::create([
                'rental_id' => $rental->id,
                'descript' => 'Masa tenggang sudah berakhir tapi barang belum dikembalikan',
            ]);
        }
        $rent = Rental::latest()->paginate();
        $title = 'Delet Rental?';
        $text = "Are you sure you want to delete?";
        confirmDelete($title, $text);
        $rental = Rental::leftjoin('accessories_categories as a', 'a.rental_id', '=', 'rentals.id')
            ->leftjoin('accessories as b', 'a.accessories_id', '=', 'b.id')
            ->select(
                'rentals.id', 'rentals.customer_id', 'rentals.item_id', 'rentals.name_company',
                'rentals.addres_company', 'rentals.phone_company', 'rentals.no_po', 'rentals.date_start',
                'rentals.date_end', 'rentals.status', 'a.rental_id',
                \DB::raw('GROUP_CONCAT(b.name) as access')
            )
            ->groupBy(
                'rentals.id', 'rentals.customer_id', 'rentals.item_id', 'rentals.name_company',
                'rentals.addres_company', 'rentals.phone_company', 'rentals.no_po', 'rentals.date_start',
                'rentals.date_end', 'rentals.status', 'a.rental_id'
            )
            ->where('status', 1)
            ->get();
        foreach ($rental as $data) {
            $dateStart = Carbon::parse($data->date_start);
            $dateEnd = Carbon::parse($data->date_end);
            $daysDifference = $dateStart->diffInDays($dateEnd);
            $data->days_difference = $daysDifference;
        }
        return view('superadmin.rental.index', compact('rental'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create($id = null)
    {
        $cust = Customer::pluck('name', 'id')->toArray();
        $item = Item::where('status', 0)->get();
        $acces = Accessories::all();
        $inject = [
            'url' => route('superadmin.rental.store'),
            'cust' => $cust,
            'item' => $item,
            'acces' => $acces
        ];
    
        if ($id) {
            $rental = Rental::findOrFail($id);
            $item = Item::where('status', '!=', 3)->get();
            $inject = [
                'url' => route('superadmin.rental.update', $id),
                'rental' => $rental,
                'cust' => $cust,
                'item' => $item,
                'acces' => $acces
            ];
        }
        return view('superadmin.rental.create', $inject);
    }    

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validate = $request->validate([
            'date_end' => 'after_or_equal:start_date',
        ]);
        return $this->save($request);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return $this->create($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validate = $request->validate([
            'date_end' => 'after_or_equal:today',
        ]);
        return $this->save($request, $id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Rental::whereId($id)->delete();
        return back();
    }

    public function save(Request $request, $id = null)
    {
        // Validasi input
        $validate = $request->validate([
            'item_id' => 'required|array',
            'customer_id' => 'required|exists:customers,id',
            'date_start' => 'required|date',
            'date_end' => 'required|date',
            'image' => $id ? 'nullable' : 'required|array',
            'image.*' => $id ? 'nullable' : 'image',
            'nominal_in' => 'required|numeric',
            'diskon' => 'numeric'
        ]);

        // Proses aksesori
        $accessories = $request->input('access', []);
        $quantities = $request->input('accessories_quantity', []);

        // Temukan atau buat baru objek Rental
        $rental = Rental::firstOrNew(['id' => $id]);
        $isEdit = $rental->exists; // Cek apakah ini proses edit

        // Jika sedang mengedit, ambil data jumlah aksesori sebelumnya
        $previousAccessoriesData = [];
        $previousReturnedData = [];
        $previousAccessoriesRows = collect();

        if ($isEdit) {
            $previousAccessoriesRows = AccessoriesCategory::withTrashed()
                ->where('rental_id', $rental->id)
                ->get();

            foreach ($previousAccessoriesRows as $previousAccessory) {
                $accessoryId = $previousAccessory->accessories_id;
                $previousReturnedData[$accessoryId] =
                    ($previousReturnedData[$accessoryId] ?? 0) + (int) ($previousAccessory->kembali ?? 0);

                if (!$previousAccessory->trashed()) {
                    $previousAccessoriesData[$accessoryId] =
                        ($previousAccessoriesData[$accessoryId] ?? 0)
                        + (int) $previousAccessory->accessories_quantity;
                }
            }
        }

        // Simpan item_id sebelumnya untuk update status item
        $previousItemIds = json_decode($rental->item_id, true) ?? [];

        $rental->customer_id = $request->input('customer_id');
        $rental->item_id = json_encode($request->item_id);
        $rental->name_company = $request->input('name_company');
        $rental->phone_company = $request->input('phone_company');
        $rental->addres_company = $request->input('addres_company');
        $rental->no_po = $request->input('no_po');
        $rental->date_start = $request->input('date_start');
        $rental->date_end = $request->input('date_end');
        $rental->nominal_in = $request->input('nominal_in');
        $rental->nominal_out = $request->input('nominal_out');
        $rental->ongkir = $request->input('ongkir');
        $rental->diskon = $request->input('diskon');
        $rental->date_pay = $request->input('date_pay');
        // Jangan mengubah status ketika edit, terutama rental yang sudah selesai.
        if (!$isEdit) {
            $rental->status = 1;
        }

        // Proses gambar jika ada
        if ($request->hasFile('image')) {
            $newImages = [];

            // Handle gambar baru
            foreach ($request->file('image') as $file) {
                $file_name = md5(now()->timestamp . $file->getClientOriginalName()) . '.jpg';
                
                try {
                    $img = ImageManagerStatic::make($file);
                    $img->resize(null, 600, function ($constraint) {
                        $constraint->aspectRatio();
                    });
                    $img->save(public_path("images/rental/{$file_name}"), 80, 'jpg');
                    $newImages[] = $file_name;
                } catch (\Exception $e) {
                    return back()->withErrors(['image' => 'Error processing the image: ' . $e->getMessage()])->withInput();
                }
            }

            // Gabungkan gambar lama dengan yang baru
            $existingImages = json_decode($rental->image, true) ?? [];
            $rental->image = json_encode(array_merge($existingImages, $newImages));
        }

        $rental->save();

        $newAccessoriesData = [];
        foreach ($accessories as $index => $accessoryId) {
            if (empty($accessoryId)) {
                continue;
            }

            $quantity = (int) ($quantities[$index] ?? 0);
            if ($quantity < 0) {
                return back()->withErrors(['message' => 'Jumlah accessories tidak valid.']);
            }

            $newAccessoriesData[$accessoryId] =
                ($newAccessoriesData[$accessoryId] ?? 0) + $quantity;
        }

        $allAccessoryIds = array_unique(array_merge(
            array_keys($previousAccessoriesData),
            array_keys($previousReturnedData),
            array_keys($newAccessoriesData)
        ));

        foreach ($allAccessoryIds as $accessoryId) {
            $quantity = (int) ($newAccessoriesData[$accessoryId] ?? 0);
            $oldQuantity = (int) ($previousAccessoriesData[$accessoryId] ?? 0);
            $accessory = Accessories::find($accessoryId);

            if (!$accessory) {
                return back()->withErrors([
                    'message' => 'Accessories dengan ID ' . $accessoryId . ' tidak ditemukan.',
                ]);
            }

            // Stok rental selesai sudah dikembalikan, jangan dihitung dua kali.
            if (!($isEdit && (int) $rental->status === 0)) {
                $stockChange = $oldQuantity - $quantity;
                if ((int) $accessory->stok + $stockChange < 0) {
                    return back()->withErrors([
                        'message' => 'Stok tidak mencukupi untuk aksesori ' . $accessory->name,
                    ]);
                }

                $accessory->stok += $stockChange;
                $accessory->save();
            }

            $rows = $previousAccessoriesRows
                ->where('accessories_id', $accessoryId)
                ->sortBy('id')
                ->values();

            $returnedQuantity = (int) ($previousReturnedData[$accessoryId] ?? 0);

            if ($rows->isEmpty()) {
                if ($quantity > 0) {
                    AccessoriesCategory::create([
                        'rental_id' => $rental->id,
                        'accessories_id' => $accessoryId,
                        'accessories_quantity' => $quantity,
                        'kembali' => 0,
                        'status_acces' => 1,
                    ]);
                }
                continue;
            }

            // Pulihkan record utama agar riwayat pengembalian tetap melekat.
            $primaryRow = $rows->first();
            if ($primaryRow->trashed()) {
                $primaryRow->restore();
            }

            $primaryRow->kembali = $returnedQuantity;
            $primaryRow->accessories_quantity = $quantity;
            $primaryRow->status_acces = $quantity > 0 ? 1 : 0;
            $primaryRow->save();

            foreach ($rows->skip(1) as $duplicateRow) {
                if (!$duplicateRow->trashed()) {
                    $duplicateRow->delete();
                }
            }
        }
        // Update status item
        $newItemIds = $request->input('item_id');
        $itemsToDeactivate = array_diff($previousItemIds, $newItemIds); // Item yang sebelumnya ada tapi tidak dipilih lagi
        $itemsToActivate = array_diff($newItemIds, $previousItemIds); // Item yang baru dipilih

        // Nonaktifkan item yang tidak dipilih lagi
        foreach ($itemsToDeactivate as $itemId) {
            $item = Item::find($itemId);
            if ($item) {
                $item->status = 0; // Ubah status item menjadi 0
                $item->save();
            }
        }

        // Aktifkan item yang baru dipilih
        foreach ($itemsToActivate as $itemId) {
            $item = Item::find($itemId);
            if ($item) {
                $item->status = 2; // Ubah status item menjadi 2
                $item->save();
            }
        }

        Alert::success('Success', 'Rental has been saved!');
        return redirect()->route('superadmin.rental.index');
    }


    public function finis($id)
    {
        $rental = Rental::findOrFail($id);
        $rental->status = 0;
        $rental->save();

        $item = Item::findOrFail($rental->item_id);
        $item->status = 0;
        $item->save();

        // Mengembalikan stok aksesori
        $accessoriesCategories = AccessoriesCategory::where('rental_id', $rental->id)->get();
        foreach ($accessoriesCategories as $accesCategory) {
            $accessory = Accessories::find($accesCategory->accessories_id);
            if ($accessory) {
                $accessory->stok += $accesCategory->accessories_quantity;
                $accessory->save();
            }
        }

        Alert::success('Success', 'Rental has been Finished');
        return redirect()->back();
    }

    public function problem($id)
    {
        $rental = Rental::findOrFail($id);
        $rental->status = 2;
        $rental->save();
        Alert::warning('Warning', 'The Rental Has Problem');
        return redirect()->back();
    }

}

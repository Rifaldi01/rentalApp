<?php

use App\Http\Controllers\RentalDivisiController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Employe\DashboardController;
use App\Http\Controllers\EditController;
use App\Http\Controllers\Employe\ItemController;
use App\Http\Controllers\Employe\AccessoriesController;
use App\Http\Controllers\Employe\MaintenanceController;
use App\Http\Controllers\Employe\RentalController;
use App\Http\Controllers\Employe\AccessoriesMaintenace;
use App\Http\Controllers\AccessoriesSaleController;
use App\Http\Controllers\Employe\IntegrationTransferController;
use App\Http\Controllers\Employe\IntegrationMappingController;

Route::get('/', function () {
    return redirect()->route('login');
});
Auth::routes([
    'register' => false
]);
Route::group(['middleware' => ['auth:web'], 'prefix' => 'employe'], function () {
    Route::resource('/profile/edit', EditController::class)->names('profile.edit');
});

Route::group(['middleware' => ['auth:web', 'role:employe'], 'prefix' => 'employe'], function () {
    Route::get('/integrasi/mapping', [IntegrationMappingController::class, 'index'])->name('employe.integration.mapping');
    Route::post('/integrasi/mapping/accessory', [IntegrationMappingController::class, 'storeAccessory'])->name('employe.integration.mapping.accessory.store');
    Route::post('/integrasi/mapping/item', [IntegrationMappingController::class, 'storeItem'])->name('employe.integration.mapping.item.store');
    Route::delete('/integrasi/mapping/accessory/{mapping}', [IntegrationMappingController::class, 'destroyAccessory'])->name('employe.integration.mapping.accessory.destroy');
    Route::delete('/integrasi/mapping/item/{mapping}', [IntegrationMappingController::class, 'destroyItem'])->name('employe.integration.mapping.item.destroy');
    Route::get('/integrasi/permintaan', [IntegrationTransferController::class, 'outgoing'])->name('employe.integration.outgoing');
    Route::get('/integrasi/permintaan/buat', [IntegrationTransferController::class, 'create'])->name('employe.integration.create');
    Route::post('/integrasi/permintaan', [IntegrationTransferController::class, 'store'])->name('employe.integration.store');
    Route::post('/integrasi/{transfer}/retry-sync', [IntegrationTransferController::class, 'retrySync'])->name('employe.integration.retry-sync');
    Route::get('/integrasi/permintaan-masuk', [IntegrationTransferController::class, 'incoming'])->name('employe.integration.incoming');
    Route::post('/integrasi/notifikasi/read', [IntegrationTransferController::class, 'markNotificationsRead'])->name('employe.integration.notifications.read');
    Route::get('/integrasi/notifikasi/feed', [IntegrationTransferController::class, 'notificationFeed'])->name('employe.integration.notifications.feed');
    Route::get('/integrasi/riwayat', [IntegrationTransferController::class, 'history'])->name('employe.integration.history');
    Route::post('/integrasi/{transfer}/approve', [IntegrationTransferController::class, 'approve'])->name('employe.integration.approve');
    Route::post('/integrasi/{transfer}/reject', [IntegrationTransferController::class, 'reject'])->name('employe.integration.reject');
    Route::post('/integrasi/{transfer}/receive', [IntegrationTransferController::class, 'receive'])->name('employe.integration.receive');
    Route::post('/integrasi/{transfer}/return', [IntegrationTransferController::class, 'returnTransfer'])->name('employe.integration.return');
    Route::post('/integrasi/{transfer}/confirm-return', [IntegrationTransferController::class, 'confirmReturn'])->name('employe.integration.confirm-return');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    Route::resource('item', ItemController::class)->names('employe.item');
    Route::get('/items/sale', [ItemController::class, 'sale'])->name('employe.sale');
    Route::delete('/item/{id}', [AccessoriesController::class, 'iteminDestroy'])->name('employe.itemin.destroy');
    Route::post('/maintenance/{id}/item', [MaintenanceController::class, 'destroy'])->name('employe.mainten.item');
    Route::post('/item/deleteimage', [ItemController::class, 'deleteImage'])->name('employe.item.deleteImage');
    Route::post('/maintenance/', [MaintenanceController::class, 'store'])->name('employe.mainten.store');
    Route::get('riwayat/item/', [ItemController::class, 'itemin'])->name('employe.item.itemin');
    Route::get('/hsty/rental', [RentalController::class, 'hsty'])->name('employe.rental.history');


    Route::get('/accessories', [AccessoriesController::class, 'index'])->name('employe.acces');
    Route::delete('/accessories/{id}', [AccessoriesController::class, 'destroy'])->name('employe.acces.destroy');
    Route::delete('/accessoriesin/{id}', [AccessoriesController::class, 'accesinDestroy'])->name('employe.accesin.destroy');
    Route::post('/sale/', [ItemController::class, 'storesale'])->name('employe.item.sale');
    Route::post('/accessories/store', [AccessoriesController::class, 'store'])->name('employe.acces.store');
    Route::put('/accessories/{id}', [AccessoriesController::class, 'update'])->name('employe.acces.update');
    Route::put('/acces-tambah/{id}', [AccessoriesController::class, 'tambah'])->name('employe.acces.tambah');
    Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('employe.mainten');
    Route::get('riwayat/accessories/', [AccessoriesController::class,'accesin'])->name('employe.accessories.accesin');
    Route::put('finis/accessories/{id}', [AccessoriesController::class,'finish'])->name('employ.acces.finish');

});

Route::group(['middleware' => ['auth:web', 'role:employe|manager'], 'prefix' => 'employe'], function () {
    Route::get('maintenace-acces/', [AccessoriesMaintenace::class, 'index'])->name('employe.mainten.access');
    Route::post('maintenace-acces/', [AccessoriesMaintenace::class, 'accesStore'])->name('employ.maintenace.accesStore');
    Route::post('maintenace-acces/finis/{id}', [AccessoriesMaintenace::class, 'finis'])->name('employe.maintenace.finis');

    Route::resource('rental-divisi', RentalDivisiController::class)->names('employe.rentaldivisi');
    Route::post('rental-divisi/finis/{id}', [RentalDivisiController::class, 'finis'])->name('employe.rentaldivisi.finis');

    Route::resource('accessories-sale/', AccessoriesSaleController::class)->names('employe.accesSale');

    Route::post('rental-kembali/{id}', [RentalController::class, 'kembali'])->name('employe.rental.kembali');
    Route::post('rental-finis/{id}', [RentalController::class, 'finis'])->name('employe.rental.finis');
    Route::post('finis-rental/{id}', [RentalController::class, 'finisRental'])->name('employe.rental.rental-finis');
    Route::get('/rental', [RentalController::class, 'index'])->name('employe.rental');
    Route::post('/rental/{id}', [RentalController::class, 'approveRental'])->name('employe.rental.approve');

});




Route::middleware('auth')->prefix('push')->name('push.')->group(function () {
    Route::post('/subscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'store'])->name('subscribe');
    Route::delete('/subscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'destroy'])->name('unsubscribe');
});

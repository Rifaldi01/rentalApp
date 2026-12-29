<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('integration/v1')->middleware(['throttle:60,1', 'integration.key'])->group(function () {
    Route::get('/catalog', [\App\Http\Controllers\Api\IntegrationTransferApiController::class, 'catalog']);
    Route::post('/mappings', [\App\Http\Controllers\Api\IntegrationMappingApiController::class, 'store']);
    Route::post('/transfers', [\App\Http\Controllers\Api\IntegrationTransferApiController::class, 'store']);
    Route::patch('/transfers/{uuid}/status', [\App\Http\Controllers\Api\IntegrationTransferApiController::class, 'updateStatus']);
});

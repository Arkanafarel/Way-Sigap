<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\WebGisController;

Route::get('/layers/{layer}', [WebGisController::class, 'getLayer']);
Route::get('/rekomendasi/{titikAwalId}', [WebGisController::class, 'rekomendasiKebijakan']);
Route::get('/export/{layer}', [WebGisController::class, 'exportLayer']);

Route::post('/tes', [WebGisController::class, 'storeTes']);
Route::put('/tes/{id}', [WebGisController::class, 'updateTes']);
Route::delete('/tes/{id}', [WebGisController::class, 'destroyTes']);

Route::post('/banjir', [WebGisController::class, 'storeBanjir']);
Route::put('/banjir/{id}', [WebGisController::class, 'updateBanjir']);
Route::delete('/banjir/{id}', [WebGisController::class, 'destroyBanjir']);

Route::put('/kecamatan/{id}', [WebGisController::class, 'updateKecamatan']);

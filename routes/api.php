<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\WebGisController;

Route::get('/layers/{layer}', [WebGisController::class, 'getLayer']);
Route::get('/rekomendasi/{titikAwalId}', [WebGisController::class, 'rekomendasiKebijakan']);
Route::get('/export/{layer}', [WebGisController::class, 'exportLayer']);

Route::get('/curah-hujan', [WebGisController::class, 'getCurahHujan']);
Route::get('/curah-hujan/tren', [WebGisController::class, 'getCurahHujanTren']);
Route::get('/curah-hujan/template-csv', [WebGisController::class, 'downloadTemplateCsvCurahHujan']);
Route::post('/curah-hujan', [WebGisController::class, 'storeCurahHujan']);
Route::delete('/curah-hujan/{periode}', [WebGisController::class, 'destroyCurahHujanPeriode']);

Route::post('/tes', [WebGisController::class, 'storeTes']);
Route::put('/tes/{id}', [WebGisController::class, 'updateTes']);
Route::delete('/tes/{id}', [WebGisController::class, 'destroyTes']);

Route::post('/banjir', [WebGisController::class, 'storeBanjir']);
Route::put('/banjir/{id}', [WebGisController::class, 'updateBanjir']);
Route::delete('/banjir/{id}', [WebGisController::class, 'destroyBanjir']);

Route::put('/kecamatan/{id}', [WebGisController::class, 'updateKecamatan']);

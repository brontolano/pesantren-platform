<?php

use App\Http\Controllers\Api\CspReportController;
use App\Http\Controllers\Api\PlatformWorkspaceApiController;
use App\Http\Controllers\Api\ThemeApiController;
use App\Http\Controllers\Api\WilayahController;
use Illuminate\Support\Facades\Route;

Route::post('/security/csp-report', [CspReportController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('security.csp-report');

Route::prefix('wilayah')->group(function () {
    Route::get('provinces', [WilayahController::class, 'provinces']);
    Route::get('cities/{provinceId}', [WilayahController::class, 'cities']);
    Route::get('districts/{cityId}', [WilayahController::class, 'districts']);
    Route::get('villages/{districtId}', [WilayahController::class, 'villages']);
});

// API Tema Panel Admin — authenticated tenant user dengan manage_tenant_settings
Route::prefix('tenant')->middleware('auth:sanctum')->group(function () {
    Route::get('/themes', [ThemeApiController::class, 'listThemes']);
    Route::get('/themes/{themeKey}', [ThemeApiController::class, 'getTheme']);
    Route::put('/theme-settings', [ThemeApiController::class, 'updateThemeSettings']);
});

// API ruang kerja pusat /platform (read-only, irisan lokal pertama).
// Keamanan host pusat & peran platform super_admin diverifikasi ulang di controller.
Route::prefix('platform')->middleware('auth:sanctum')->group(function () {
    Route::get('/me', [PlatformWorkspaceApiController::class, 'me']);
    Route::get('/summary', [PlatformWorkspaceApiController::class, 'summary']);
    Route::get('/tenants', [PlatformWorkspaceApiController::class, 'tenants']);
});

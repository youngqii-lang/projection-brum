<?php

use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PaymentMethodController;
use App\Http\Controllers\Api\SalesController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Dashboard Analytics
|--------------------------------------------------------------------------
| Semua endpoint di-prefix /api/v1/... (otomatis dapat prefix /api dari
| Laravel, jadi URL lengkapnya http://domain/api/v1/...)
|
| Kalau nanti butuh proteksi login, tinggal bungkus group ini dengan
| middleware('auth:sanctum').
*/

Route::prefix('v1')->group(function () {
    // Card ringkasan paling atas (Total Revenue, Total Transaksi, dst)
    Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

    // Card "Analisa Tren & Performa" - chart utama dengan filter metric/granularity
    Route::get('/analytics/trend', [AnalyticsController::class, 'trend']);
    Route::get('/analytics/table', [AnalyticsController::class, 'table']);

    // Card "Metode Pembayaran"
    Route::get('/payment-methods', [PaymentMethodController::class, 'distribution']);

    // Card "Kontribusi Sales"
    Route::get('/sales/contribution', [SalesController::class, 'contribution']);
});
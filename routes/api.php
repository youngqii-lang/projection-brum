<?php

use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\PaymentMethodController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// 3 card besar + 4 card kecil di paling atas dashboard
Route::prefix('dashboard')->group(function () {
    Route::get('/summary', [DashboardController::class, 'summary']);
});

// Section "Analisa Tren & Performa" (bar/line/area/table) + donut "Kontribusi Sales"
// + donut "Metode Pembayaran"
Route::prefix('analytics')->group(function () {
    Route::get('/trend', [AnalyticsController::class, 'trend']);
    Route::get('/contribution', [AnalyticsController::class, 'contribution']);
    Route::get('/payment-methods', [PaymentMethodController::class, 'index']);
});

// Tombol "Export ke Excel" di dashboard
Route::prefix('export')->group(function () {
    Route::get('/analytics', [ExportController::class, 'analytics']);
});
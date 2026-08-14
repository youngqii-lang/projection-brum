<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * GET /api/v1/dashboard/summary
     *
     * Query params (semua opsional):
     * - start_date=2026-07-01
     * - end_date=2026-07-31
     * - apps[]=CEREBRUM&apps[]=JADIASN
     *
     * Response dipakai untuk card: Total Revenue, Total Transaksi,
     * Total Downloader, Unique Buyers, AOV, User Repeat Order, Konversi.
     */
    public function summary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'apps' => ['nullable', 'array'],
            'apps.*' => ['string'],
        ]);

        $trxQuery = Transaction::query();
        $downloadQuery = Download::query();

        if (!empty($validated['start_date']) && !empty($validated['end_date'])) {
            $trxQuery->whereBetween('transaction_date', [$validated['start_date'], $validated['end_date']]);
            $downloadQuery->whereBetween('downloaded_at', [$validated['start_date'], $validated['end_date']]);
        }

        if (!empty($validated['apps'])) {
            $trxQuery->whereHas('app', fn ($q) => $q->whereIn('code', $validated['apps']));
            $downloadQuery->whereHas('app', fn ($q) => $q->whereIn('code', $validated['apps']));
        }

        $totalRevenue = (clone $trxQuery)->sum('amount');
        $totalTransaksi = (clone $trxQuery)->count();
        $totalDownloader = (clone $downloadQuery)->count();
        $uniqueBuyers = (clone $trxQuery)->distinct('email')->count('email');
        $repeatOrder = (clone $trxQuery)->where('is_repeat_order', true)->count();

        $aov = $totalTransaksi > 0 ? $totalRevenue / $totalTransaksi : 0;
        $konversi = $totalDownloader > 0 ? ($totalTransaksi / $totalDownloader) * 100 : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'total_revenue' => (float) $totalRevenue,
                'total_transaksi' => $totalTransaksi,
                'total_downloader' => $totalDownloader,
                'unique_buyers' => $uniqueBuyers,
                'aov' => round($aov, 2),
                'user_repeat_order' => $repeatOrder,
                'konversi_persen' => round($konversi, 2),
            ],
        ]);
    }
}
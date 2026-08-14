<?php

namespace App\Http\Controllers\Api;

use App\Exports\AnalyticsExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\AnalyticsFilterRequest;
use App\Models\DailyMetric;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    /**
     * GET /api/export/analytics
     *
     * Tombol "Export ke Excel" di dashboard tinggal arahkan ke URL ini
     * (dengan filter yang sama seperti yang sedang ditampilkan), browser
     * akan otomatis mendownload file .xlsx.
     *
     * Query params sama seperti /api/analytics/trend:
     *   start_date, end_date, platform[]
     */
    public function analytics(AnalyticsFilterRequest $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $platformCodes = $request->input('platform');

        $rows = DailyMetric::query()
            ->whereBetween('metric_date', [$startDate, $endDate])
            ->when($platformCodes, function ($query) use ($platformCodes) {
                $query->whereHas('platform', fn ($q) => $q->whereIn('code', $platformCodes));
            })
            ->with('platform:id,code,name')
            ->orderBy('metric_date')
            ->get();

        $filename = "analytics-{$startDate}_{$endDate}.xlsx";

        return Excel::download(new AnalyticsExport($rows), $filename);
    }
}
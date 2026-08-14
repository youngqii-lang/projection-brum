<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AnalyticsController extends Controller
{
    /**
     * Daftar metric yang tersedia di tab atas card "Analisa Tren & Performa".
     * Tipe chart (bar/line/area/pie/table) sengaja TIDAK ada di sini karena
     * itu murni urusan rendering di frontend, backend cukup kirim data mentah.
     */
    protected array $validMetrics = [
        'revenue', 'transactions', 'downloader', 'conversion', 'user_baru', 'repeat_order',
    ];

    protected array $validGranularities = ['daily', 'weekly', 'monthly'];

    /**
     * GET /api/v1/analytics/trend
     *
     * Query params (wajib):
     * - metric=revenue|transactions|downloader|conversion|user_baru|repeat_order
     * - granularity=daily|weekly|monthly
     * - start_date=2026-07-01
     * - end_date=2026-07-31
     *
     * Query params (opsional):
     * - apps[]=CEREBRUM&apps[]=JADIASN  (kalau kosong, tampilkan semua app)
     */
    public function trend(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'metric' => ['required', Rule::in($this->validMetrics)],
            'granularity' => ['required', Rule::in($this->validGranularities)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'apps' => ['nullable', 'array'],
            'apps.*' => ['string'],
        ]);

        $metric = $validated['metric'];
        $granularity = $validated['granularity'];
        $startDate = $validated['start_date'];
        $endDate = $validated['end_date'];
        $appCodes = $validated['apps'] ?? null;

        // Format grouping tanggal, khusus untuk PostgreSQL (Supabase)
        $periodFormat = match ($granularity) {
            'daily' => 'YYYY-MM-DD',
            'weekly' => 'IYYY-IW',
            'monthly' => 'YYYY-MM',
        };

        if ($metric === 'downloader') {
            $data = $this->getDownloaderTrend($periodFormat, $startDate, $endDate, $appCodes);
        } elseif ($metric === 'conversion') {
            $data = $this->getConversionTrend($periodFormat, $startDate, $endDate, $appCodes);
        } else {
            $data = $this->getTransactionTrend($metric, $periodFormat, $startDate, $endDate, $appCodes);
        }

        return response()->json([
            'success' => true,
            'metric' => $metric,
            'granularity' => $granularity,
            'data' => $data,
        ]);
    }

    /**
     * GET /api/v1/analytics/table
     * Query params sama persis dengan /trend.
     * Dipisah jadi endpoint sendiri supaya frontend bisa bedakan "mode tabel"
     * tanpa perlu tahu detail backend — tapi datanya sama, cuma alias.
     */
    public function table(Request $request): JsonResponse
    {
        return $this->trend($request);
    }

    protected function getTransactionTrend(
        string $metric,
        string $periodFormat,
        string $startDate,
        string $endDate,
        ?array $appCodes
    ): array {
        $query = Transaction::query()
            ->join('apps', 'apps.id', '=', 'transactions.app_id')
            ->when($appCodes, fn ($q) => $q->whereIn('apps.code', $appCodes))
            ->whereBetween('transaction_date', [$startDate, $endDate]);

        if ($metric === 'user_baru') {
            $query->whereIn('transactions.id', function ($sub) {
                $sub->selectRaw('MIN(id)')->from('transactions')->groupBy('email');
            });
        }

        if ($metric === 'repeat_order') {
            $query->where('transactions.is_repeat_order', true);
        }

        $rows = $query
            ->select(
                DB::raw("to_char(transaction_date, '{$periodFormat}') as period"),
                'apps.code as app_code',
                DB::raw('COUNT(*) as jumlah_trx'),
                DB::raw('SUM(amount) as revenue')
            )
            ->groupBy('period', 'apps.code')
            ->orderBy('period')
            ->get();

        // Untuk user_baru & repeat_order, tabel di frontend butuh 2 kolom
        // (Jumlah Trx & Revenue) sekaligus, sisanya cukup 1 angka saja.
        if (in_array($metric, ['user_baru', 'repeat_order'], true)) {
            return $this->reshapeBoth($rows);
        }

        $valueField = $metric === 'transactions' ? 'jumlah_trx' : 'revenue';

        return $this->reshapeSingle($rows, $valueField);
    }

    protected function getDownloaderTrend(
        string $periodFormat,
        string $startDate,
        string $endDate,
        ?array $appCodes
    ): array {
        $rows = Download::query()
            ->join('apps', 'apps.id', '=', 'downloads.app_id')
            ->when($appCodes, fn ($q) => $q->whereIn('apps.code', $appCodes))
            ->whereBetween('downloaded_at', [$startDate, $endDate])
            ->select(
                DB::raw("to_char(downloaded_at, '{$periodFormat}') as period"),
                'apps.code as app_code',
                DB::raw('COUNT(*) as jumlah')
            )
            ->groupBy('period', 'apps.code')
            ->orderBy('period')
            ->get();

        return $this->reshapeSingle($rows, 'jumlah');
    }

    protected function getConversionTrend(
        string $periodFormat,
        string $startDate,
        string $endDate,
        ?array $appCodes
    ): array {
        $trxRows = Transaction::query()
            ->join('apps', 'apps.id', '=', 'transactions.app_id')
            ->when($appCodes, fn ($q) => $q->whereIn('apps.code', $appCodes))
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->select(
                DB::raw("to_char(transaction_date, '{$periodFormat}') as period"),
                'apps.code as app_code',
                DB::raw('COUNT(*) as jumlah_trx')
            )
            ->groupBy('period', 'apps.code')
            ->get();

        $downloadRows = Download::query()
            ->join('apps', 'apps.id', '=', 'downloads.app_id')
            ->when($appCodes, fn ($q) => $q->whereIn('apps.code', $appCodes))
            ->whereBetween('downloaded_at', [$startDate, $endDate])
            ->select(
                DB::raw("to_char(downloaded_at, '{$periodFormat}') as period"),
                'apps.code as app_code',
                DB::raw('COUNT(*) as jumlah_download')
            )
            ->groupBy('period', 'apps.code')
            ->get();

        $trx = [];
        foreach ($trxRows as $row) {
            $trx[$row->period][$row->app_code] = (int) $row->jumlah_trx;
        }

        $downloads = [];
        foreach ($downloadRows as $row) {
            $downloads[$row->period][$row->app_code] = (int) $row->jumlah_download;
        }

        $periods = array_unique(array_merge(array_keys($trx), array_keys($downloads)));
        sort($periods);

        $result = [];
        foreach ($periods as $period) {
            $appCodesInPeriod = array_unique(array_merge(
                array_keys($trx[$period] ?? []),
                array_keys($downloads[$period] ?? [])
            ));

            $entry = ['period' => $period];
            foreach ($appCodesInPeriod as $code) {
                $t = $trx[$period][$code] ?? 0;
                $d = $downloads[$period][$code] ?? 0;
                $entry[$code] = $d > 0 ? round(($t / $d) * 100, 2) : 0.0;
            }

            $result[] = $entry;
        }

        return $result;
    }

    /**
     * Bentuk hasil: [{period, APPCODE1: nilai, APPCODE2: nilai, ...}, ...]
     * Cocok langsung dipakai sebagai data chart bar/line/area/table.
     */
    protected function reshapeSingle($rows, string $valueField): array
    {
        $grouped = [];

        foreach ($rows as $row) {
            $grouped[$row->period][$row->app_code] = (float) $row->{$valueField};
        }

        $result = [];
        foreach ($grouped as $period => $values) {
            $result[] = array_merge(['period' => $period], $values);
        }

        return $result;
    }

    /**
     * Bentuk hasil: [{period, apps: {APPCODE1: {jumlah_trx, revenue}, ...}}, ...]
     * Dipakai untuk tab User Baru & Repeat Order yang butuh 2 kolom sekaligus.
     */
    protected function reshapeBoth($rows): array
    {
        $grouped = [];

        foreach ($rows as $row) {
            $grouped[$row->period][$row->app_code] = [
                'jumlah_trx' => (int) $row->jumlah_trx,
                'revenue' => (float) $row->revenue,
            ];
        }

        $result = [];
        foreach ($grouped as $period => $values) {
            $result[] = ['period' => $period, 'apps' => $values];
        }

        return $result;
    }
}
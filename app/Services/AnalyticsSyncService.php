<?php

namespace App\Services;

use App\Models\ApiSyncLog;
use App\Models\DailyMetric;
use App\Models\PaymentMethodMetric;
use App\Models\Platform;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnalyticsSyncService
{
    public function __construct(protected CompanyApiService $companyApi)
    {
    }

    /**
     * Entry point utama, dipanggil dari command analytics:sync (yang
     * dijadwalkan jalan tiap 1 jam). Menjalankan semua jenis sync yang ada.
     */
    public function syncAll(?string $date = null): array
    {
        $date = $date ?? now()->toDateString();

        return [
            'daily_metrics' => $this->syncDailyMetrics($date),
            'payment_methods' => $this->syncPaymentMethods($date),
        ];
    }

    /**
     * Tarik data metrik harian per platform, lalu upsert ke tabel daily_metrics.
     * Aman dijalankan berkali-kali untuk tanggal yang sama (tidak duplikat),
     * karena pakai updateOrCreate berdasarkan (platform_id, metric_date).
     */
    public function syncDailyMetrics(string $date): array
    {
        $log = $this->startLog('daily_metrics');
        $synced = 0;

        try {
            $rawData = $this->companyApi->getDailyMetrics($date);

            DB::transaction(function () use ($rawData, $date, &$synced) {
                foreach ($rawData as $item) {
                    $platform = Platform::firstOrCreate(
                        ['code' => $item['platform_code']],
                        ['name' => $item['platform_name'] ?? $item['platform_code']]
                    );

                    DailyMetric::updateOrCreate(
                        [
                            'platform_id' => $platform->id,
                            'metric_date' => $date,
                        ],
                        [
                            'revenue' => $item['revenue'] ?? 0,
                            'transactions' => $item['transactions'] ?? 0,
                            'downloader' => $item['downloader'] ?? 0,
                            'unique_buyers' => $item['unique_buyers'] ?? 0,
                            'user_baru_count' => $item['user_baru_count'] ?? 0,
                            'user_baru_revenue' => $item['user_baru_revenue'] ?? 0,
                            'repeat_order_count' => $item['repeat_order_count'] ?? 0,
                            'repeat_order_revenue' => $item['repeat_order_revenue'] ?? 0,
                        ]
                    );

                    $synced++;
                }
            });

            $this->finishLog($log, 'success', $synced);
        } catch (Throwable $e) {
            Log::error('Sync daily_metrics gagal', ['error' => $e->getMessage()]);
            $this->finishLog($log, 'failed', $synced, $e->getMessage());
        }

        return ['synced' => $synced, 'status' => $log->fresh()->status];
    }

    /**
     * Tarik data distribusi metode pembayaran, lalu upsert ke
     * tabel payment_method_metrics.
     */
    public function syncPaymentMethods(string $date): array
    {
        $log = $this->startLog('payment_methods');
        $synced = 0;

        try {
            $rawData = $this->companyApi->getPaymentMethodMetrics($date);

            DB::transaction(function () use ($rawData, $date, &$synced) {
                foreach ($rawData as $item) {
                    PaymentMethodMetric::updateOrCreate(
                        [
                            'metric_date' => $date,
                            'payment_method' => $item['payment_method'],
                        ],
                        [
                            'revenue' => $item['revenue'] ?? 0,
                            'transactions' => $item['transactions'] ?? 0,
                        ]
                    );

                    $synced++;
                }
            });

            $this->finishLog($log, 'success', $synced);
        } catch (Throwable $e) {
            Log::error('Sync payment_methods gagal', ['error' => $e->getMessage()]);
            $this->finishLog($log, 'failed', $synced, $e->getMessage());
        }

        return ['synced' => $synced, 'status' => $log->fresh()->status];
    }

    protected function startLog(string $syncType): ApiSyncLog
    {
        return ApiSyncLog::create([
            'sync_type' => $syncType,
            'status' => 'running',
            'started_at' => Carbon::now(),
        ]);
    }

    protected function finishLog(ApiSyncLog $log, string $status, int $recordsSynced, ?string $message = null): void
    {
        $log->update([
            'status' => $status,
            'records_synced' => $recordsSynced,
            'message' => $message,
            'finished_at' => Carbon::now(),
        ]);
    }
}
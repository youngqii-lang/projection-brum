<?php

namespace App\Console\Commands;

use App\Services\AnalyticsSyncService;
use Illuminate\Console\Command;

class SyncAnalyticsData extends Command
{
    /**
     * Jalankan manual buat testing: php artisan analytics:sync
     * Atau untuk tanggal tertentu: php artisan analytics:sync --date=2026-08-01
     */
    protected $signature = 'analytics:sync {--date= : Tanggal spesifik (Y-m-d), default hari ini}';

    protected $description = 'Tarik data analytics dari API perusahaan dan simpan ke database lokal';

    public function handle(AnalyticsSyncService $syncService): int
    {
        $date = $this->option('date') ?? now()->toDateString();

        $this->info("Mulai sinkronisasi data untuk tanggal: {$date}");

        $result = $syncService->syncAll($date);

        foreach ($result as $type => $summary) {
            $this->line("- {$type}: {$summary['synced']} baris ({$summary['status']})");
        }

        $failed = collect($result)->contains(fn ($r) => $r['status'] === 'failed');

        if ($failed) {
            $this->error('Sebagian sinkronisasi gagal. Cek storage/logs/laravel.log untuk detail error.');

            return self::FAILURE;
        }

        $this->info('Sinkronisasi selesai.');

        return self::SUCCESS;
    }
}
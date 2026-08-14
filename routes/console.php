<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Jadwal: Tarik data dari API perusahaan setiap 1 jam sekali
|--------------------------------------------------------------------------
| Ini hanya MENDAFTARKAN jadwalnya. Agar benar-benar jalan otomatis,
| server (VPS/hosting) harus punya satu baris cron job yang menjalankan
| scheduler Laravel setiap menit — lihat README.md untuk detailnya.
*/
Schedule::command('analytics:sync')
    ->hourly()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/analytics-sync.log'));
<?php

namespace Database\Seeders;

use App\Models\App;
use Illuminate\Database\Seeder;

class AppSeeder extends Seeder
{
    /**
     * Jalankan: php artisan db:seed --class=AppSeeder
     */
    public function run(): void
    {
        $apps = [
            ['code' => 'CEREBRUM',      'name' => 'Cerebrum',       'color' => '#7C6FF0'],
            ['code' => 'JADIASN',       'name' => 'Jadi ASN',       'color' => '#22C55E'],
            ['code' => 'JADIBUMN',      'name' => 'Jadi BUMN',      'color' => '#F59E0B'],
            ['code' => 'JADIPOLISI',    'name' => 'Jadi Polisi',    'color' => '#EF4444'],
            ['code' => 'JADIPRAJURIT',  'name' => 'Jadi Prajurit',  'color' => '#8B5CF6'],
            ['code' => 'JADISEKDIN',    'name' => 'Jadi Sekdin',    'color' => '#EC4899'],
            ['code' => 'JADIBEASISWA',  'name' => 'Jadi Beasiswa',  'color' => '#06B6D4'],
            ['code' => 'PSIKOTESKERJA', 'name' => 'Psikotes Kerja', 'color' => '#F97316'],
            ['code' => 'JAGOTPA',       'name' => 'Jago TPA',       'color' => '#14B8A6'],
            ['code' => 'JADIPPPK',      'name' => 'Jadi PPPK',      'color' => '#F43F5E'],
            ['code' => 'JADIOJK',       'name' => 'Jadi OJK',       'color' => '#3B82F6'],
            ['code' => 'JADIPCPM',      'name' => 'Jadi PCPM',      'color' => '#10B981'],
            ['code' => 'TOEFLACADEMY',  'name' => 'TOEFL Academy',  'color' => '#EAB308'],
        ];

        foreach ($apps as $app) {
            App::updateOrCreate(['code' => $app['code']], $app);
        }
    }
}
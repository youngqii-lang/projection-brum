<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Service ini adalah SATU-SATUNYA titik di aplikasi yang bicara langsung
 * ke API perusahaan. Kalau nanti ada perubahan endpoint/format dari sisi
 * perusahaan, cukup ubah di file ini saja — service/controller lain tidak
 * perlu disentuh.
 *
 * PENTING: endpoint path & bentuk response di bawah ini masih CONTOH.
 * Sesuaikan dengan dokumentasi API asli dari perusahaan (base URL, nama
 * endpoint, nama field, dan cara autentikasi).
 */
class CompanyApiService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.company_api.base_url'), '/');
        $this->apiKey = (string) config('services.company_api.api_key');
        $this->timeout = (int) config('services.company_api.timeout', 30);
    }

    /**
     * Ambil data metrik harian per platform/aplikasi untuk 1 tanggal.
     *
     * Contoh bentuk data yang DIHARAPKAN dari API perusahaan (sesuaikan):
     * [
     *   [
     *     'platform_code'        => 'cerebrum',
     *     'platform_name'        => 'Cerebrum',
     *     'revenue'              => 953300,
     *     'transactions'         => 8,
     *     'downloader'           => 40,
     *     'unique_buyers'        => 7,
     *     'user_baru_count'      => 5,
     *     'user_baru_revenue'    => 500000,
     *     'repeat_order_count'   => 3,
     *     'repeat_order_revenue' => 300000,
     *   ],
     *   ...
     * ]
     */
    public function getDailyMetrics(string $date): array
    {
        return $this->get('/analytics/daily', ['date' => $date]);
    }

    /**
     * Ambil data distribusi metode pembayaran untuk 1 tanggal.
     *
     * Contoh bentuk data yang DIHARAPKAN dari API perusahaan (sesuaikan):
     * [
     *   ['payment_method' => 'QRIS', 'revenue' => 1200000, 'transactions' => 15],
     *   ...
     * ]
     */
    public function getPaymentMethodMetrics(string $date): array
    {
        return $this->get('/analytics/payment-methods', ['date' => $date]);
    }

    /**
     * Helper generik untuk GET request ke API perusahaan.
     * Ganti header/cara autentikasi di sini kalau ternyata bukan Bearer token
     * (misal pakai API key di query string, atau header custom).
     */
    protected function get(string $endpoint, array $query = []): array
    {
        $response = Http::withToken($this->apiKey)
            ->timeout($this->timeout)
            ->acceptJson()
            ->get("{$this->baseUrl}{$endpoint}", $query);

        if ($response->failed()) {
            Log::error('CompanyApiService: request gagal', [
                'endpoint' => $endpoint,
                'query' => $query,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException(
                "Gagal mengambil data dari API perusahaan ({$endpoint}): HTTP {$response->status()}"
            );
        }

        // Sebagian API membungkus data di dalam key "data", sebagian tidak.
        // Baris ini mencoba dua-duanya. Sesuaikan kalau bentuknya beda lagi.
        return $response->json('data', $response->json()) ?? [];
    }
}
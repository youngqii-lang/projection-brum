<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AnalyticsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(protected Collection $rows)
    {
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'Tanggal',
            'Platform',
            'Revenue',
            'Transaksi',
            'Downloader',
            'Unique Buyers',
            'User Baru (Jumlah)',
            'User Baru (Revenue)',
            'Repeat Order (Jumlah)',
            'Repeat Order (Revenue)',
            'AOV',
            'Konversi (%)',
        ];
    }

    public function map($row): array
    {
        $aov = $row->transactions > 0 ? round($row->revenue / $row->transactions) : 0;
        $konversi = $row->downloader > 0
            ? round(($row->transactions / $row->downloader) * 100, 2)
            : 0;

        return [
            $row->metric_date->format('Y-m-d'),
            $row->platform->name,
            $row->revenue,
            $row->transactions,
            $row->downloader,
            $row->unique_buyers,
            $row->user_baru_count,
            $row->user_baru_revenue,
            $row->repeat_order_count,
            $row->repeat_order_revenue,
            $aov,
            $konversi,
        ];
    }
}
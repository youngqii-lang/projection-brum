<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SalesController extends Controller
{
    protected array $validMetrics = ['revenue', 'transactions', 'repeat_order'];

    /**
     * GET /api/v1/sales/contribution
     *
     * Query params (opsional):
     * - metric=revenue|transactions|repeat_order (default: repeat_order)
     * - start_date=2026-07-01
     * - end_date=2026-07-31
     */
    public function contribution(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'metric' => ['nullable', Rule::in($this->validMetrics)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $metric = $validated['metric'] ?? 'repeat_order';

        $query = Transaction::query()
            ->join('apps', 'apps.id', '=', 'transactions.app_id')
            ->when(
                !empty($validated['start_date']) && !empty($validated['end_date']),
                fn ($q) => $q->whereBetween('transaction_date', [$validated['start_date'], $validated['end_date']])
            );

        if ($metric === 'repeat_order') {
            $query->where('transactions.is_repeat_order', true);
        }

        $rows = $query
            ->select(
                'apps.code as app_code',
                'apps.name as app_name',
                DB::raw('COUNT(*) as jumlah_transaksi'),
                DB::raw('SUM(amount) as total_revenue')
            )
            ->groupBy('apps.code', 'apps.name')
            ->orderByDesc($metric === 'revenue' ? 'total_revenue' : 'jumlah_transaksi')
            ->get();

        $total = $metric === 'revenue' ? $rows->sum('total_revenue') : $rows->sum('jumlah_transaksi');

        $data = $rows->map(function ($row) use ($metric, $total) {
            $value = $metric === 'revenue' ? (float) $row->total_revenue : (int) $row->jumlah_transaksi;

            return [
                'app_code' => $row->app_code,
                'app_name' => $row->app_name,
                'value' => $value,
                'percentage' => $total > 0 ? round(($value / $total) * 100, 1) : 0,
            ];
        });

        return response()->json([
            'success' => true,
            'metric' => $metric,
            'total' => $metric === 'revenue' ? (float) $total : (int) $total,
            'data' => $data,
        ]);
    }
}
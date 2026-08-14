<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentMethodController extends Controller
{
    /**
     * GET /api/v1/payment-methods
     *
     * Query params (opsional):
     * - type=revenue|transactions (default: revenue)
     * - start_date=2026-07-01
     * - end_date=2026-07-31
     * - apps[]=CEREBRUM
     */
    public function distribution(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', Rule::in(['revenue', 'transactions'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'apps' => ['nullable', 'array'],
            'apps.*' => ['string'],
        ]);

        $type = $validated['type'] ?? 'revenue';

        $query = Transaction::query()
            ->join('apps', 'apps.id', '=', 'transactions.app_id')
            ->when(!empty($validated['apps']), fn ($q) => $q->whereIn('apps.code', $validated['apps']))
            ->when(
                !empty($validated['start_date']) && !empty($validated['end_date']),
                fn ($q) => $q->whereBetween('transaction_date', [$validated['start_date'], $validated['end_date']])
            );

        $rows = $query
            ->select(
                'payment_method',
                DB::raw('COUNT(*) as jumlah_transaksi'),
                DB::raw('SUM(amount) as total_revenue')
            )
            ->groupBy('payment_method')
            ->orderByDesc($type === 'revenue' ? 'total_revenue' : 'jumlah_transaksi')
            ->get();

        $total = $type === 'revenue' ? $rows->sum('total_revenue') : $rows->sum('jumlah_transaksi');

        $data = $rows->map(function ($row) use ($type, $total) {
            $value = $type === 'revenue' ? (float) $row->total_revenue : (int) $row->jumlah_transaksi;

            return [
                'payment_method' => $row->payment_method,
                'value' => $value,
                'percentage' => $total > 0 ? round(($value / $total) * 100, 1) : 0,
            ];
        });

        return response()->json([
            'success' => true,
            'type' => $type,
            'data' => $data,
        ]);
    }
}
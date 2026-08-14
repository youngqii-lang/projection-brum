<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'platform_id',
        'metric_date',
        'revenue',
        'transactions',
        'downloader',
        'unique_buyers',
        'user_baru_count',
        'user_baru_revenue',
        'repeat_order_count',
        'repeat_order_revenue',
    ];

    protected $casts = [
        'metric_date' => 'date',
        'revenue' => 'decimal:2',
        'user_baru_revenue' => 'decimal:2',
        'repeat_order_revenue' => 'decimal:2',
    ];

    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }
}
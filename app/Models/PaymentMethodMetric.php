<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentMethodMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'metric_date',
        'payment_method',
        'revenue',
        'transactions',
    ];

    protected $casts = [
        'metric_date' => 'date',
        'revenue' => 'decimal:2',
    ];
}
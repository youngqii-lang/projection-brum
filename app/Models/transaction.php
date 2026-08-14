<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $fillable = [
        'app_id',
        'trx_id',
        'email',
        'amount',
        'payment_method',
        'is_repeat_order',
        'transaction_date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_repeat_order' => 'boolean',
        'transaction_date' => 'datetime',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(App::class);
    }

    /**
     * Transaksi pertama tiap email dianggap "user baru".
     */
    public function scopeNewUser(Builder $query): Builder
    {
        return $query->whereIn('transactions.id', function ($sub) {
            $sub->selectRaw('MIN(id)')
                ->from('transactions')
                ->groupBy('email');
        });
    }

    public function scopeRepeatOrder(Builder $query): Builder
    {
        return $query->where('transactions.is_repeat_order', true);
    }
}
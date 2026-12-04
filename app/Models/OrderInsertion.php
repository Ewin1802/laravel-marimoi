<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderInsertion extends Model
{
    protected $fillable = [
        'order_id', 'user_id', 'reason', 'transaction_time',
        'stock_deducted', 'stamp_awarded',
    ];

    protected $casts = [
        'stock_deducted' => 'boolean',
        'stamp_awarded' => 'boolean',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'symbol',
        'side',
        'price',
        'amount',
        'filled_amount',
        'status',
        'fee'
    ];

    protected $casts = [
        'price' => 'decimal:8',
        'amount' => 'decimal:8',
        'filled_amount' => 'decimal:8',
        'fee' => 'decimal:8',
    ];

    protected $appends = [
        'total_value',
        'remaining_amount'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getTotalValueAttribute()
    {
        return $this->price * $this->amount;
    }

    public function getRemainingAmountAttribute()
    {
        return $this->amount - $this->filled_amount;
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isBuy(): bool
    {
        return $this->side === 'buy';
    }

    public function isSell(): bool
    {
        return $this->side === 'sell';
    }
}

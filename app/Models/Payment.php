<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const TYPE_PAYMENT = 'payment';

    public const TYPE_REFUND = 'refund';

    public const METHODS = [
        'cash' => 'Tunai',
        'transfer' => 'Transfer bank',
        'qris' => 'QRIS',
        'other' => 'Lainnya',
    ];

    protected $fillable = [
        'payment_number',
        'order_id',
        'type',
        'amount',
        'method',
        'paid_at',
        'reference_number',
        'proof_path',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getSignedAmountAttribute(): float
    {
        $amount = (float) $this->amount;

        return $this->type === self::TYPE_REFUND ? -$amount : $amount;
    }

    public function isRefund(): bool
    {
        return $this->type === self::TYPE_REFUND;
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? ucfirst($this->method);
    }

    public function typeLabel(): string
    {
        return $this->isRefund() ? 'Pengembalian dana' : 'Pembayaran';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    public const TYPE_OPENING = 'opening';

    public const TYPE_PURCHASE = 'purchase';

    public const TYPE_USAGE = 'usage';

    public const TYPE_ADJUSTMENT_IN = 'adjustment_in';

    public const TYPE_ADJUSTMENT_OUT = 'adjustment_out';

    public const TYPE_LABELS = [
        self::TYPE_OPENING => 'Saldo awal',
        self::TYPE_PURCHASE => 'Pembelian',
        self::TYPE_USAGE => 'Pemakaian',
        self::TYPE_ADJUSTMENT_IN => 'Penyesuaian masuk',
        self::TYPE_ADJUSTMENT_OUT => 'Penyesuaian keluar',
    ];

    public const TYPE_TONES = [
        self::TYPE_OPENING => 'info',
        self::TYPE_PURCHASE => 'olive',
        self::TYPE_USAGE => 'dark',
        self::TYPE_ADJUSTMENT_IN => 'beige',
        self::TYPE_ADJUSTMENT_OUT => 'warning',
    ];

    protected $fillable = [
        'material_id',
        'type',
        'quantity',
        'unit_cost',
        'total_cost',
        'stock_after',
        'reference_type',
        'reference_id',
        'reference_number',
        'notes',
        'created_by',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'stock_after' => 'decimal:3',
            'occurred_at' => 'datetime',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->type] ?? ucfirst($this->type);
    }

    public function getTypeToneAttribute(): string
    {
        return self::TYPE_TONES[$this->type] ?? 'neutral';
    }
}

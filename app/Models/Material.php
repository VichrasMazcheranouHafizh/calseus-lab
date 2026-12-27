<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Material extends Model
{
    use SoftDeletes;

    public const CATEGORIES = [
        'alat' => 'Alat & sikat',
        'cleaning' => 'Bahan pembersih',
        'restoration' => 'Bahan restorasi',
        'finishing' => 'Finishing & pewarnaan',
        'packaging' => 'Kemasan & pelengkap',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'code',
        'name',
        'category',
        'unit',
        'stock',
        'min_stock',
        'average_cost',
        'last_purchase_price',
        'supplier_id',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'decimal:3',
            'min_stock' => 'decimal:3',
            'average_cost' => 'decimal:2',
            'last_purchase_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class)->latest('occurred_at')->latest('id');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(MaterialUsage::class)->latest('used_at');
    }

    public function isLowStock(): bool
    {
        return (float) $this->stock <= (float) $this->min_stock;
    }

    public function stockValue(): float
    {
        return (float) $this->stock * (float) $this->average_cost;
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }
}

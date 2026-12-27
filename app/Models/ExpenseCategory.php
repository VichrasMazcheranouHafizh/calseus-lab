<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseCategory extends Model
{
    public const TYPE_EXPENSE = 'expense';

    public const TYPE_INVENTORY = 'inventory';

    public const TYPE_CAPITAL = 'capital';

    public const TYPE_LABELS = [
        self::TYPE_EXPENSE => 'Beban operasional',
        self::TYPE_INVENTORY => 'Pembelian persediaan',
        self::TYPE_CAPITAL => 'Pembelian aset',
    ];

    public const SLUG_INVENTORY = 'pembelian_bahan';

    public const SLUG_ADJUSTMENT = 'penyesuaian_persediaan';

    public const SLUG_CAPITAL = 'pembelian_aset';

    protected $fillable = [
        'name',
        'slug',
        'type',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? ucfirst($this->type);
    }
}

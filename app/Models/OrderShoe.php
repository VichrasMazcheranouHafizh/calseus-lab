<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderShoe extends Model
{
    protected $fillable = [
        'order_id',
        'shoe_number',
        'shoe_type',
        'brand',
        'material',
        'color',
        'size',
    ];

    protected function casts(): array
    {
        return [
            'shoe_number' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function inspection(): HasOne
    {
        return $this->hasOne(Inspection::class);
    }

    public function passport(): HasOne
    {
        return $this->hasOne(CarePassport::class);
    }

    public function orderServices(): HasMany
    {
        return $this->hasMany(OrderService::class);
    }

    public function qualityChecks(): HasMany
    {
        return $this->hasMany(QualityCheck::class)->latest('checked_at');
    }

    public function label(): string
    {
        return 'Sepatu #'.$this->shoe_number.' — '.$this->shoe_type;
    }

    public function identityLine(): string
    {
        return collect([$this->brand, $this->material, $this->color, $this->size ? 'Ukuran '.$this->size : null])
            ->filter()
            ->implode(' · ');
    }
}

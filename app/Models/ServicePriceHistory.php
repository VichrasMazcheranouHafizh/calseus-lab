<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServicePriceHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'service_id',
        'changed_by',
        'old_price_min',
        'old_price_max',
        'new_price_min',
        'new_price_max',
        'reason',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_price_min' => 'decimal:2',
            'old_price_max' => 'decimal:2',
            'new_price_min' => 'decimal:2',
            'new_price_max' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}

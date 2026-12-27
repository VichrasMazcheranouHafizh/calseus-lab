<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerAppointmentShoe extends Model
{
    protected $fillable = [
        'appointment_id', 'order_shoe_id', 'shoe_number', 'shoe_type', 'brand', 'model',
        'color', 'material', 'condition_notes', 'service_unknown',
    ];

    protected function casts(): array
    {
        return ['shoe_number' => 'integer', 'service_unknown' => 'boolean'];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(CustomerAppointment::class, 'appointment_id');
    }

    public function orderShoe(): BelongsTo
    {
        return $this->belongsTo(OrderShoe::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(CustomerAppointmentService::class, 'appointment_shoe_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(CustomerAppointmentPhoto::class, 'appointment_shoe_id');
    }
}

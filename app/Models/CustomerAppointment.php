<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerAppointment extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING => 'Menunggu konfirmasi',
        self::STATUS_CONFIRMED => 'Dikonfirmasi',
        self::STATUS_REJECTED => 'Tidak dapat dijadwalkan',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    protected $fillable = [
        'booking_number',
        'customer_id',
        'appointment_slot_id',
        'order_id',
        'status',
        'appointment_type',
        'area',
        'address',
        'location_notes',
        'customer_notes',
        'internal_notes',
        'inspection_requested',
        'handled_by',
        'confirmed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return ['inspection_requested' => 'boolean', 'confirmed_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(AppointmentSlot::class, 'appointment_slot_id');
    }

    public function shoes(): HasMany
    {
        return $this->hasMany(CustomerAppointmentShoe::class, 'appointment_id')->orderBy('shoe_number');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}

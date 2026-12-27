<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAppointmentService extends Model
{
    protected $fillable = ['appointment_shoe_id', 'service_id', 'service_name', 'estimate_min', 'estimate_max'];

    protected function casts(): array
    {
        return ['estimate_min' => 'decimal:2', 'estimate_max' => 'decimal:2'];
    }

    public function shoe(): BelongsTo
    {
        return $this->belongsTo(CustomerAppointmentShoe::class, 'appointment_shoe_id');
    }
}

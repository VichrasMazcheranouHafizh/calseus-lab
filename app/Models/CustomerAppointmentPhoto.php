<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAppointmentPhoto extends Model
{
    protected $fillable = ['appointment_shoe_id', 'path', 'original_name', 'mime', 'size'];

    public function shoe(): BelongsTo
    {
        return $this->belongsTo(CustomerAppointmentShoe::class, 'appointment_shoe_id');
    }
}

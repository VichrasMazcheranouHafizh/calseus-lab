<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AppointmentSlot extends Model
{
    protected $fillable = ['starts_at', 'capacity', 'reserved_count', 'is_open'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'capacity' => 'integer', 'reserved_count' => 'integer', 'is_open' => 'boolean'];
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(CustomerAppointment::class);
    }

    public function hasCapacity(): bool
    {
        return $this->is_open && $this->reserved_count < $this->capacity && $this->starts_at->isFuture();
    }
}

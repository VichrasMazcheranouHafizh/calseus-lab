<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkLog extends Model
{
    protected $fillable = [
        'order_id',
        'order_shoe_id',
        'order_service_id',
        'treatment_record_id',
        'operator_id',
        'started_at',
        'ended_at',
        'duration_seconds',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'duration_seconds' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function shoe(): BelongsTo
    {
        return $this->belongsTo(OrderShoe::class, 'order_shoe_id');
    }

    public function orderService(): BelongsTo
    {
        return $this->belongsTo(OrderService::class);
    }

    public function treatment(): BelongsTo
    {
        return $this->belongsTo(TreatmentRecord::class, 'treatment_record_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function isRunning(): bool
    {
        return $this->ended_at === null;
    }

    public function durationForDisplay(): int
    {
        if ($this->duration_seconds !== null) {
            return $this->duration_seconds;
        }

        return $this->ended_at === null
            ? max(0, now()->diffInSeconds($this->started_at, false))
            : max(0, $this->started_at->diffInSeconds($this->ended_at, false));
    }
}

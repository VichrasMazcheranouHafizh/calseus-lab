<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TreatmentRecord extends Model
{
    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'order_service_id',
        'order_shoe_id',
        'operator_id',
        'status',
        'started_at',
        'finished_at',
        'duration_seconds',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'duration_seconds' => 'integer',
        ];
    }

    public function orderService(): BelongsTo
    {
        return $this->belongsTo(OrderService::class);
    }

    public function shoe(): BelongsTo
    {
        return $this->belongsTo(OrderShoe::class, 'order_shoe_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function workLogs(): HasMany
    {
        return $this->hasMany(WorkLog::class)->orderBy('started_at');
    }

    public function completions(): HasMany
    {
        return $this->hasMany(SopCompletion::class);
    }

    public function materialUsages(): HasMany
    {
        return $this->hasMany(MaterialUsage::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function requiredStepsComplete(): bool
    {
        return $this->completions->where('is_required', true)->every(fn (SopCompletion $c) => $c->is_checked);
    }

    public function runningLog(): ?WorkLog
    {
        return $this->workLogs->firstWhere('ended_at', null);
    }

    public function hasCompletedLog(): bool
    {
        return $this->workLogs->contains(fn (WorkLog $log) => $log->ended_at !== null && $log->duration_seconds > 0);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderService extends Model
{
    public const STATUS_RECOMMENDED = 'recommended';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::STATUS_RECOMMENDED => 'Menunggu keputusan',
        self::STATUS_APPROVED => 'Disetujui',
        self::STATUS_REJECTED => 'Ditolak pelanggan',
        self::STATUS_IN_PROGRESS => 'Dikerjakan',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    public const STATUS_TONES = [
        self::STATUS_RECOMMENDED => 'warning',
        self::STATUS_APPROVED => 'info',
        self::STATUS_REJECTED => 'danger',
        self::STATUS_IN_PROGRESS => 'dark',
        self::STATUS_COMPLETED => 'olive',
        self::STATUS_CANCELLED => 'neutral',
    ];

    public const INCLUDED_STATUSES = [
        self::STATUS_APPROVED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
    ];

    protected $fillable = [
        'order_id',
        'order_shoe_id',
        'service_id',
        'service_code',
        'service_name',
        'service_category',
        'price',
        'status',
        'is_additional',
        'approval_batch',
        'price_locked_at',
        'recommended_at',
        'recommended_by',
        'recommendation_reason',
        'approved_at',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_additional' => 'boolean',
            'approval_batch' => 'integer',
            'price_locked_at' => 'datetime',
            'recommended_at' => 'datetime',
            'approved_at' => 'datetime',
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

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function treatmentRecord(): HasOne
    {
        return $this->hasOne(TreatmentRecord::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusToneAttribute(): string
    {
        return self::STATUS_TONES[$this->status] ?? 'neutral';
    }

    public function isLocked(): bool
    {
        return in_array($this->status, self::INCLUDED_STATUSES, true);
    }

    public function isPendingDecision(): bool
    {
        return $this->status === self::STATUS_RECOMMENDED;
    }
}

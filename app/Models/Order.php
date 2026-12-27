<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const STATUS_NEW = 'new';

    public const STATUS_INSPECTION = 'inspection';

    public const STATUS_WAITING_APPROVAL = 'waiting_approval';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_QUALITY_CONTROL = 'quality_control';

    public const STATUS_READY_FOR_PICKUP = 'ready_for_pickup';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::STATUS_NEW => 'Pesanan Baru',
        self::STATUS_INSPECTION => 'Inspeksi',
        self::STATUS_WAITING_APPROVAL => 'Menunggu Persetujuan',
        self::STATUS_APPROVED => 'Disetujui',
        self::STATUS_IN_PROGRESS => 'Dikerjakan',
        self::STATUS_QUALITY_CONTROL => 'Quality Control',
        self::STATUS_READY_FOR_PICKUP => 'Siap Diambil',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    public const STATUS_TONES = [
        self::STATUS_NEW => 'neutral',
        self::STATUS_INSPECTION => 'beige',
        self::STATUS_WAITING_APPROVAL => 'warning',
        self::STATUS_APPROVED => 'info',
        self::STATUS_IN_PROGRESS => 'dark',
        self::STATUS_QUALITY_CONTROL => 'warning',
        self::STATUS_READY_FOR_PICKUP => 'olive',
        self::STATUS_COMPLETED => 'olive',
        self::STATUS_CANCELLED => 'danger',
    ];

    public const ACTIVE_STATUSES = [
        self::STATUS_APPROVED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_QUALITY_CONTROL,
        self::STATUS_READY_FOR_PICKUP,
    ];

    public const CANCELLABLE_STATUSES = [
        self::STATUS_NEW,
        self::STATUS_INSPECTION,
        self::STATUS_WAITING_APPROVAL,
        self::STATUS_APPROVED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_QUALITY_CONTROL,
        self::STATUS_READY_FOR_PICKUP,
    ];

    protected $fillable = [
        'order_number',
        'customer_id',
        'status',
        'status_before_approval',
        'approval_round',
        'estimated_completion_date',
        'customer_notes',
        'internal_notes',
        'subtotal',
        'approved_total',
        'approved_at',
        'approved_by_name',
        'approval_notes',
        'started_at',
        'submitted_to_qc_at',
        'ready_at',
        'completed_at',
        'completed_by',
        'cancelled_at',
        'cancellation_reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'estimated_completion_date' => 'date',
            'approval_round' => 'integer',
            'subtotal' => 'decimal:2',
            'approved_total' => 'decimal:2',
            'approved_at' => 'datetime',
            'started_at' => 'datetime',
            'submitted_to_qc_at' => 'datetime',
            'ready_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function customerReview(): HasOne
    {
        return $this->hasOne(CustomerReview::class);
    }

    public function paymentSubmissions(): HasMany
    {
        return $this->hasMany(CustomerPaymentSubmission::class);
    }

    public function shoes(): HasMany
    {
        return $this->hasMany(OrderShoe::class)->orderBy('shoe_number');
    }

    public function orderServices(): HasMany
    {
        return $this->hasMany(OrderService::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function treatments(): HasManyThrough
    {
        return $this->hasManyThrough(TreatmentRecord::class, OrderService::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusToneAttribute(): string
    {
        return self::STATUS_TONES[$this->status] ?? 'neutral';
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, self::CANCELLABLE_STATUSES, true);
    }

    public function netPaid(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments->sum(fn (Payment $payment) => $payment->signed_amount);
        }

        $payments = $this->payments()->get(['type', 'amount']);

        return (float) $payments->sum(fn (Payment $payment) => $payment->signed_amount);
    }

    public function payableTotal(): float
    {
        return $this->approved_total !== null ? (float) $this->approved_total : 0.0;
    }

    public function remainingBalance(): float
    {
        return round(max(0, $this->payableTotal() - $this->netPaid()), 2);
    }

    /**
     * @return array{label: string, tone: string, paid: float, remaining: float}
     */
    public function paymentSummary(): array
    {
        $paid = $this->netPaid();
        $total = $this->payableTotal();
        $remaining = round(max(0, $total - $paid), 2);

        if ($this->isCancelled()) {
            return [
                'label' => $paid > 0.009 ? 'Perlu pengembalian dana' : 'Dibatalkan',
                'tone' => $paid > 0.009 ? 'warning' : 'neutral',
                'paid' => $paid,
                'remaining' => $remaining,
            ];
        }

        if ($this->approved_total === null) {
            return ['label' => 'Belum ditagihkan', 'tone' => 'neutral', 'paid' => $paid, 'remaining' => 0.0];
        }

        if ($remaining <= 0.009 && $paid >= $total) {
            return ['label' => 'Lunas', 'tone' => 'olive', 'paid' => $paid, 'remaining' => 0.0];
        }

        if ($paid > 0.009) {
            return ['label' => 'Dibayar sebagian', 'tone' => 'warning', 'paid' => $paid, 'remaining' => $remaining];
        }

        return ['label' => 'Belum dibayar', 'tone' => 'danger', 'paid' => $paid, 'remaining' => $remaining];
    }

    public function paymentStatusLabel(): string
    {
        return $this->paymentSummary()['label'];
    }

    public function paymentStatusTone(): string
    {
        return $this->paymentSummary()['tone'];
    }

    public function canRecordPayment(): bool
    {
        return in_array($this->status, [
            self::STATUS_APPROVED,
            self::STATUS_IN_PROGRESS,
            self::STATUS_QUALITY_CONTROL,
            self::STATUS_READY_FOR_PICKUP,
        ], true);
    }
}

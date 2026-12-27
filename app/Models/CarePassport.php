<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarePassport extends Model
{
    public const QC_PENDING = 'pending';

    public const QC_PASSED = 'passed';

    public const QC_FAILED = 'failed';

    public const QC_LABELS = [
        self::QC_PENDING => 'Belum diperiksa',
        self::QC_PASSED => 'Lulus QC',
        self::QC_FAILED => 'Belum lulus QC',
    ];

    public const QC_TONES = [
        self::QC_PENDING => 'neutral',
        self::QC_PASSED => 'olive',
        self::QC_FAILED => 'danger',
    ];

    protected $fillable = [
        'order_shoe_id',
        'passport_number',
        'qc_status',
        'after_notes',
        'aftercare_instructions',
        'final_checked_at',
        'final_operator_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'final_checked_at' => 'datetime',
        ];
    }

    public function shoe(): BelongsTo
    {
        return $this->belongsTo(OrderShoe::class, 'order_shoe_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PassportPhoto::class);
    }

    public function beforePhotos(): HasMany
    {
        return $this->photos()->where('type', PassportPhoto::TYPE_BEFORE)->orderBy('id');
    }

    public function afterPhotos(): HasMany
    {
        return $this->photos()->where('type', PassportPhoto::TYPE_AFTER)->orderBy('id');
    }

    public function qualityChecks(): HasMany
    {
        return $this->hasMany(QualityCheck::class)->latest('checked_at');
    }

    public function finalOperator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'final_operator_id');
    }

    public function getQcLabelAttribute(): string
    {
        return self::QC_LABELS[$this->qc_status] ?? ucfirst($this->qc_status);
    }

    public function getQcToneAttribute(): string
    {
        return self::QC_TONES[$this->qc_status] ?? 'neutral';
    }

    public function isAfterDocumented(): bool
    {
        return filled($this->after_notes)
            && filled($this->aftercare_instructions)
            && $this->final_checked_at !== null
            && $this->final_operator_id !== null
            && $this->afterPhotos()->exists();
    }
}

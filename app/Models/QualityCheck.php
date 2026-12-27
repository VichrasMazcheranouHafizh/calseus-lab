<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QualityCheck extends Model
{
    public const CHECK_FIELDS = [
        'cleanliness_ok' => 'Kondisi kebersihan',
        'dryness_ok' => 'Kondisi kekeringan',
        'glue_ok' => 'Pemeriksaan lem',
        'stitching_ok' => 'Pemeriksaan jahitan',
        'finishing_ok' => 'Pemeriksaan finishing',
        'service_conformity_ok' => 'Kesesuaian hasil dengan layanan',
    ];

    protected $fillable = [
        'care_passport_id',
        'order_shoe_id',
        'checked_by',
        'cleanliness_ok',
        'dryness_ok',
        'glue_ok',
        'stitching_ok',
        'finishing_ok',
        'service_conformity_ok',
        'notes',
        'passed',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'cleanliness_ok' => 'boolean',
            'dryness_ok' => 'boolean',
            'glue_ok' => 'boolean',
            'stitching_ok' => 'boolean',
            'finishing_ok' => 'boolean',
            'service_conformity_ok' => 'boolean',
            'passed' => 'boolean',
            'checked_at' => 'datetime',
        ];
    }

    public function passport(): BelongsTo
    {
        return $this->belongsTo(CarePassport::class, 'care_passport_id');
    }

    public function shoe(): BelongsTo
    {
        return $this->belongsTo(OrderShoe::class, 'order_shoe_id');
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inspection extends Model
{
    public const CONDITION_FIELDS = [
        'upper_condition' => 'Upper / bagian atas',
        'midsole_condition' => 'Midsole',
        'outsole_condition' => 'Outsole / sol',
        'stitching_condition' => 'Jahitan',
        'glue_condition' => 'Lem',
        'other_damage_condition' => 'Kerusakan lainnya',
    ];

    public const GRADES = [
        'baik' => 'Baik',
        'ringan' => 'Rusak ringan',
        'sedang' => 'Rusak sedang',
        'berat' => 'Rusak berat',
    ];

    public const GRADE_TONES = [
        'baik' => 'olive',
        'ringan' => 'beige',
        'sedang' => 'warning',
        'berat' => 'danger',
    ];

    protected $fillable = [
        'order_shoe_id',
        'inspected_by',
        'inspected_at',
        'upper_condition',
        'midsole_condition',
        'outsole_condition',
        'stitching_condition',
        'glue_condition',
        'other_damage_condition',
        'condition_grade',
        'damage_description',
        'inspector_notes',
        'recommendation_notes',
    ];

    protected function casts(): array
    {
        return [
            'inspected_at' => 'datetime',
        ];
    }

    public function shoe(): BelongsTo
    {
        return $this->belongsTo(OrderShoe::class, 'order_shoe_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function getConditionGradeLabelAttribute(): string
    {
        return self::GRADES[$this->condition_grade] ?? ucfirst((string) $this->condition_grade);
    }

    public function getConditionGradeToneAttribute(): string
    {
        return self::GRADE_TONES[$this->condition_grade] ?? 'neutral';
    }

    public static function conditionLabel(?string $value): string
    {
        return self::GRADES[$value] ?? ucfirst((string) $value);
    }
}

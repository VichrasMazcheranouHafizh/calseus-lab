<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use SoftDeletes;

    public const CATEGORIES = [
        'peralatan' => 'Peralatan kerja',
        'elektronik' => 'Elektronik',
        'mebel' => 'Mebel & penunjang',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'name',
        'category',
        'purchase_date',
        'purchase_cost',
        'residual_value',
        'useful_life_months',
        'notes',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'purchase_cost' => 'decimal:2',
            'residual_value' => 'decimal:2',
            'useful_life_months' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function depreciableBase(): float
    {
        return max(0, (float) $this->purchase_cost - (float) $this->residual_value);
    }

    public function monthlyDepreciation(): float
    {
        if ($this->useful_life_months <= 0) {
            return 0.0;
        }

        return $this->depreciableBase() / $this->useful_life_months;
    }

    /**
     * Straight-line depreciation, accrued proportionally per day within each
     * month from the purchase date. Adjacent reporting periods add up exactly.
     */
    public function accumulatedDepreciation(?CarbonInterface $asOf = null): float
    {
        $asOf = $asOf ? $asOf->copy() : now();
        if ($this->purchase_date->greaterThan($asOf->copy()->endOfDay())) {
            return 0.0;
        }

        $monthly = $this->monthlyDepreciation();
        if ($monthly <= 0) {
            return 0.0;
        }

        $cursor = $this->purchase_date->copy()->startOfMonth();
        $lastMonth = $this->purchase_date->copy()->startOfMonth()->addMonthsNoOverflow($this->useful_life_months - 1);
        $asOfMonth = $asOf->copy()->startOfMonth();
        if ($asOfMonth->lessThan($lastMonth)) {
            $lastMonth = $asOfMonth;
        }

        $total = 0.0;
        while ($cursor->lessThanOrEqualTo($lastMonth)) {
            $monthStart = $cursor->copy()->startOfMonth();
            $monthEnd = $cursor->copy()->endOfMonth();
            $from = $monthStart->greaterThan($this->purchase_date) ? $monthStart->copy() : $this->purchase_date->copy()->startOfDay();
            $to = $monthEnd->lessThan($asOf) ? $monthEnd->copy() : $asOf->copy();
            if ($to->greaterThanOrEqualTo($from)) {
                $days = $from->diffInDays($to) + 1;
                $daysInMonth = $monthEnd->day;
                $total += $monthly * ($days / $daysInMonth);
            }
            $cursor->addMonthNoOverflow();
        }

        return round(min($this->depreciableBase(), $total), 2);
    }

    public function bookValue(?CarbonInterface $asOf = null): float
    {
        $asOf = $asOf ? $asOf->copy() : now();
        if ($this->purchase_date->greaterThan($asOf->copy()->endOfDay())) {
            return 0.0;
        }

        return round((float) $this->purchase_cost - $this->accumulatedDepreciation($asOf), 2);
    }

    public function elapsedMonths(CarbonInterface $asOf): int
    {
        $start = $this->purchase_date->copy()->startOfMonth();
        $end = $asOf->copy()->startOfMonth();
        if ($end->lessThan($start)) {
            return 0;
        }

        $months = ($end->year - $start->year) * 12 + ($end->month - $start->month) + 1;

        return min($months, $this->useful_life_months);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }
}

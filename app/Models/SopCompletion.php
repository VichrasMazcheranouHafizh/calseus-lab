<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SopCompletion extends Model
{
    protected $fillable = [
        'treatment_record_id',
        'sop_step_id',
        'step_title',
        'is_required',
        'is_checked',
        'checked_by',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'is_checked' => 'boolean',
            'checked_at' => 'datetime',
        ];
    }

    public function treatment(): BelongsTo
    {
        return $this->belongsTo(TreatmentRecord::class, 'treatment_record_id');
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(SopStep::class, 'sop_step_id');
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}

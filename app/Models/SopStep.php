<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SopStep extends Model
{
    protected $fillable = [
        'sop_template_id',
        'position',
        'title',
        'description',
        'is_required',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_required' => 'boolean',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(SopTemplate::class, 'sop_template_id');
    }
}

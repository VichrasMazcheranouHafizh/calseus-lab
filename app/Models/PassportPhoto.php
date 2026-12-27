<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PassportPhoto extends Model
{
    public const TYPE_BEFORE = 'before';

    public const TYPE_AFTER = 'after';

    public const TYPES = [
        self::TYPE_BEFORE => 'Foto before',
        self::TYPE_AFTER => 'Foto after',
    ];

    protected $fillable = [
        'care_passport_id',
        'type',
        'path',
        'original_name',
        'mime',
        'size',
        'caption',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public function passport(): BelongsTo
    {
        return $this->belongsTo(CarePassport::class, 'care_passport_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }
}

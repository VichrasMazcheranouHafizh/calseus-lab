<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MarketingContent extends Model
{
    use SoftDeletes;

    public const CHANNELS = [
        'instagram' => 'Instagram',
        'whatsapp' => 'WhatsApp',
        'print' => 'Materi cetak',
        'other' => 'Lainnya',
    ];

    public const TYPES = [
        'content' => 'Konten media sosial',
        'campaign' => 'Kampanye',
        'catalog' => 'Katalog layanan',
        'testimonial' => 'Dokumentasi testimoni',
        'promo' => 'Materi promosi',
    ];

    public const STATUSES = [
        'draft' => 'Draf',
        'scheduled' => 'Terjadwal',
        'published' => 'Terbit',
        'archived' => 'Diarsipkan',
    ];

    public const STATUS_TONES = [
        'draft' => 'neutral',
        'scheduled' => 'warning',
        'published' => 'olive',
        'archived' => 'neutral',
    ];

    protected $fillable = [
        'title',
        'channel',
        'type',
        'status',
        'scheduled_for',
        'published_at',
        'content',
        'file_path',
        'file_name',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function channelLabel(): string
    {
        return self::CHANNELS[$this->channel] ?? ucfirst($this->channel);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusTone(): string
    {
        return self::STATUS_TONES[$this->status] ?? 'neutral';
    }
}

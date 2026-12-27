<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    public const CATEGORIES = [
        'mahasiswa' => 'Mahasiswa',
        'pelajar' => 'Pelajar',
        'masyarakat_umum' => 'Masyarakat umum',
        'pegiat_olahraga' => 'Pegiat olahraga',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'customer_code',
        'name',
        'whatsapp',
        'area',
        'address',
        'category',
        'notes',
        'registered_at',
        'privacy_consented_at',
        'is_archived',
    ];

    protected function casts(): array
    {
        return [
            'registered_at' => 'date',
            'privacy_consented_at' => 'datetime',
            'is_archived' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(CustomerAppointment::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(CustomerReview::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(CustomerNotification::class);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Lainnya';
    }

    public function maskedWhatsapp(): string
    {
        $digits = preg_replace('/\D+/', '', $this->whatsapp) ?? '';
        if (strlen($digits) < 6) {
            return '••••••';
        }

        return substr($digits, 0, 4).'••••'.substr($digits, -2);
    }

    public function isRepeatCustomer(): bool
    {
        $count = $this->relationLoaded('orders')
            ? $this->orders->where('status', '!=', Order::STATUS_CANCELLED)->count()
            : $this->orders()->where('status', '!=', Order::STATUS_CANCELLED)->count();

        return $count > 1;
    }
}

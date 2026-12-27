<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use SoftDeletes;

    public const CATEGORIES = [
        'cleaning' => 'Cleaning',
        'restoration' => 'Restoration',
        'repair' => 'Repair',
    ];

    public const CATEGORY_IMAGES = [
        'cleaning' => 'images/service-cleaning.jpg',
        'restoration' => 'images/service-restoration.jpg',
        'repair' => 'images/service-repair.jpg',
    ];

    public const SERVICE_IMAGE_DIRECTORY = 'images/services';

    public const SERVICE_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

    protected $fillable = [
        'code',
        'name',
        'slug',
        'category',
        'description',
        'price_min',
        'price_max',
        'estimated_hours',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_min' => 'decimal:2',
            'price_max' => 'decimal:2',
            'estimated_hours' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(ServicePriceHistory::class);
    }

    public function sopTemplate()
    {
        return $this->hasOne(SopTemplate::class);
    }

    public function hasRange(): bool
    {
        return $this->price_max !== null && (float) $this->price_max > (float) $this->price_min;
    }

    public function priceLabel(): string
    {
        if ($this->hasRange()) {
            return rupiah($this->price_min).' – '.rupiah($this->price_max);
        }

        return rupiah($this->price_min);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    public function imageUrl(): string
    {
        $serviceImage = $this->serviceImage();

        if ($serviceImage !== null) {
            return asset(self::SERVICE_IMAGE_DIRECTORY.'/'.$serviceImage['name']).'?v='.$serviceImage['mtime'];
        }

        return asset(self::CATEGORY_IMAGES[$this->category] ?? self::CATEGORY_IMAGES['repair']);
    }

    /**
     * Cari gambar khusus layanan di public/images/services/{slug}.{ext}.
     * Jika ada beberapa format, file dengan waktu modifikasi terbaru yang dipakai.
     *
     * @return array{name: string, mtime: int}|null
     */
    protected function serviceImage(): ?array
    {
        $slug = strtolower((string) $this->slug);

        if ($slug === '') {
            return null;
        }

        $directory = public_path(self::SERVICE_IMAGE_DIRECTORY);

        if (! is_dir($directory)) {
            return null;
        }

        $selected = null;

        foreach (scandir($directory) ?: [] as $name) {
            if (str_starts_with($name, '.') || ! is_file($directory.DIRECTORY_SEPARATOR.$name)) {
                continue;
            }

            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $baseName = strtolower(pathinfo($name, PATHINFO_FILENAME));

            if ($baseName !== $slug || ! in_array($extension, self::SERVICE_IMAGE_EXTENSIONS, true)) {
                continue;
            }

            $mtime = filemtime($directory.DIRECTORY_SEPARATOR.$name) ?: 0;

            if ($selected === null || $mtime > $selected['mtime']) {
                $selected = ['name' => $name, 'mtime' => $mtime];
            }
        }

        return $selected;
    }

    public function imagePositionClass(): string
    {
        return $this->category === 'cleaning' ? 'object-top' : 'object-center';
    }

    public function estimatedLabel(): string
    {
        $hours = $this->estimated_hours;
        if ($hours === null || $hours <= 0) {
            return 'Belum diatur';
        }
        if ($hours < 24) {
            return $hours.' jam';
        }
        $days = (int) ceil($hours / 24);

        return $days.' hari';
    }
}

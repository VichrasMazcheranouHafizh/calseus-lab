<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = ['key', 'value', 'group', 'label', 'type', 'sort_order'];

    /** @var array<string, string|null>|null */
    private static ?array $cache = null;

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (self::$cache === null) {
            self::$cache = self::query()->pluck('value', 'key')->all();
        }

        $value = self::$cache[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    public static function set(string $key, mixed $value): void
    {
        self::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value === null ? null : (string) $value]
        );
        self::flushCache();
    }

    public static function flushCache(): void
    {
        self::$cache = null;
    }

    public static function allKeyed(): array
    {
        return self::query()->pluck('value', 'key')->all();
    }
}

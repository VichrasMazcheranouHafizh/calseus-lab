<?php

use App\Models\SystemSetting;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    function rupiah(float|int|string|null $amount, bool $withDecimals = false): string
    {
        $value = (float) ($amount ?? 0);
        $sign = $value < 0 ? '-' : '';
        $decimals = $withDecimals && abs($value - round($value)) > 0.004 ? 2 : 0;

        return $sign.'Rp'.number_format(abs($value), $decimals, ',', '.');
    }
}

if (! function_exists('format_date')) {
    function format_date(CarbonInterface|string|null $date, string $fallback = '—'): string
    {
        if (blank($date)) {
            return $fallback;
        }

        return Carbon::parse($date)->timezone(config('app.timezone'))->format('d/m/Y');
    }
}

if (! function_exists('format_datetime')) {
    function format_datetime(CarbonInterface|string|null $date, string $fallback = '—'): string
    {
        if (blank($date)) {
            return $fallback;
        }

        return Carbon::parse($date)->timezone(config('app.timezone'))->format('d/m/Y H:i');
    }
}

if (! function_exists('format_duration')) {
    function format_duration(int|float|null $seconds): string
    {
        $seconds = max(0, (int) round($seconds ?? 0));
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($hours > 0) {
            return $hours.'j '.$minutes.'m';
        }
        if ($minutes > 0) {
            return $minutes.'m';
        }

        return $seconds.'d';
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return SystemSetting::get($key, $default);
    }
}

if (! function_exists('mask_phone')) {
    function mask_phone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
        if (strlen($digits) < 6) {
            return '••••••';
        }

        return substr($digits, 0, 4).'••••'.substr($digits, -2);
    }
}

if (! function_exists('number_short')) {
    function number_short(float|int|string|null $value, int $decimals = 0): string
    {
        return number_format((float) ($value ?? 0), $decimals, ',', '.');
    }
}

if (! function_exists('rupiah_compact')) {
    function rupiah_compact(float|int|string|null $amount): string
    {
        $value = (float) ($amount ?? 0);
        $abs = abs($value);
        $sign = $value < 0 ? '-' : '';
        if ($abs >= 1_000_000_000) {
            return $sign.'Rp'.number_format($abs / 1_000_000_000, 1, ',', '.').' M';
        }
        if ($abs >= 1_000_000) {
            return $sign.'Rp'.number_format($abs / 1_000_000, 1, ',', '.').' jt';
        }
        if ($abs >= 1_000) {
            return $sign.'Rp'.number_format($abs / 1_000, 0, ',', '.').' rb';
        }

        return rupiah($value);
    }
}

if (! function_exists('brand_logo_url')) {
    function brand_logo_url(): ?string
    {
        $directory = public_path('images/logo');

        if (! is_dir($directory)) {
            return null;
        }

        $extensions = ['svg', 'png', 'webp', 'jpg', 'jpeg'];
        $candidates = [];

        foreach (scandir($directory) ?: [] as $name) {
            if (str_starts_with($name, '.')) {
                continue;
            }

            $path = $directory.DIRECTORY_SEPARATOR.$name;

            if (! is_file($path)) {
                continue;
            }

            if (in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), $extensions, true)) {
                $candidates[] = $name;
            }
        }

        if ($candidates === []) {
            return null;
        }

        $chosen = null;

        foreach (['logo.svg', 'logo.png', 'logo.webp', 'logo.jpg', 'logo.jpeg'] as $preferred) {
            if (in_array($preferred, $candidates, true)) {
                $chosen = $preferred;
                break;
            }
        }

        if ($chosen === null) {
            sort($candidates);
            $chosen = $candidates[0];
        }

        $path = $directory.DIRECTORY_SEPARATOR.$chosen;

        return asset('images/logo/'.$chosen).'?v='.filemtime($path);
    }
}

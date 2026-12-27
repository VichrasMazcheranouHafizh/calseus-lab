<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

class Period
{
    public const PRESETS = [
        'today' => 'Hari ini',
        'this_week' => 'Minggu ini',
        'this_month' => 'Bulan ini',
        'this_year' => 'Tahun ini',
        'last_7_days' => '7 hari terakhir',
        'last_30_days' => '30 hari terakhir',
        'custom' => 'Rentang tanggal',
    ];

    public static function resolve(Request $request, string $defaultPreset = 'this_month', array $only = []): array
    {
        $allowed = $only ?: array_keys(self::PRESETS);
        $preset = (string) $request->query('period', $defaultPreset);
        if (! in_array($preset, $allowed, true)) {
            $preset = $defaultPreset;
        }

        $now = Carbon::now(config('app.timezone'));

        switch ($preset) {
            case 'today':
                $start = $now->copy()->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'this_week':
                $start = $now->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
                $end = $now->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
                break;
            case 'this_year':
                $start = $now->copy()->startOfYear();
                $end = $now->copy()->endOfYear();
                break;
            case 'last_7_days':
                $start = $now->copy()->subDays(6)->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'last_30_days':
                $start = $now->copy()->subDays(29)->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'custom':
                $start = self::parseDate($request->query('start_date')) ?? $now->copy()->startOfMonth();
                $end = self::parseDate($request->query('end_date')) ?? $now->copy()->endOfDay();
                $start = $start->startOfDay();
                $end = $end->endOfDay();
                if ($end->lessThan($start)) {
                    [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
                }
                break;
            case 'this_month':
            default:
                $preset = 'this_month';
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfMonth();
                break;
        }

        return [
            'preset' => $preset,
            'start' => $start,
            'end' => $end,
            'label' => self::PRESETS[$preset] ?? 'Periode',
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
        ];
    }

    public static function fromDates(?string $startDate, ?string $endDate): array
    {
        $now = Carbon::now(config('app.timezone'));
        $start = self::parseDate($startDate) ?? $now->copy()->startOfMonth();
        $end = self::parseDate($endDate) ?? $now->copy()->endOfMonth();

        if ($end->lessThan($start)) {
            [$start, $end] = [$end, $start];
        }

        return [
            'start' => $start->copy()->startOfDay(),
            'end' => $end->copy()->endOfDay(),
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'label' => format_date($start).' – '.format_date($end),
        ];
    }

    public static function parseDate(?string $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    public static function days(array $period): int
    {
        return $period['start']->copy()->startOfDay()->diffInDays($period['end']->copy()->startOfDay()) + 1;
    }
}

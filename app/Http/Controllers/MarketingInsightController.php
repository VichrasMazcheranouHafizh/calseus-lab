<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Services\AnalyticsService;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketingInsightController extends Controller
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function index(Request $request): View
    {
        $period = Period::resolve($request, 'this_month');
        abort_if($period['start']->diffInDays($period['end']) > 400, 422, 'Rentang periode terlalu panjang.');
        $a = $this->analytics->forPeriod($period['start'], $period['end']);

        // Only non-financial metrics are exposed to marketing insights.
        $metrics = [
            'orders_count' => $a['orders_count'],
            'shoes_count' => $a['shoes_count'],
            'active_customers' => $a['active_customers'],
            'new_customers' => $a['new_customers'],
            'repeat_customers' => $a['repeat_customers'],
            'repeat_rate' => $a['repeat_rate'],
            'popular_services' => $a['popular_services'],
            'target_weekly' => $a['target_weekly'],
            'period_target' => $a['period_target'],
            'target_attainment_pct' => $a['target_attainment_pct'],
            'days' => $a['days'],
        ];

        $services = Service::query()->where('is_active', true)->orderBy('sort_order')->get();

        return view('marketing.insights', [
            'period' => $period,
            'metrics' => $metrics,
            'services' => $services,
        ]);
    }
}

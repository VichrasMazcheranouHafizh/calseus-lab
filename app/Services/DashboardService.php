<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Material;
use App\Models\Order;
use App\Models\OrderService;
use App\Models\OrderShoe;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function __construct(
        private readonly FinancialReportService $financial,
        private readonly AnalyticsService $analytics,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function data(Carbon $start, Carbon $end): array
    {
        $today = now()->startOfDay();
        $analytics = $this->analytics->forPeriod($start, $end);
        $pl = $this->financial->profitLoss($start, $end);

        $ordersToday = Order::query()
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('created_at', [$today, now()->endOfDay()])
            ->count();

        $queue = [
            'intake' => Order::query()->whereIn('status', [Order::STATUS_NEW, Order::STATUS_INSPECTION])->count(),
            'waiting_approval' => Order::query()->where('status', Order::STATUS_WAITING_APPROVAL)->count(),
            'approved' => Order::query()->where('status', Order::STATUS_APPROVED)->count(),
            'in_progress' => Order::query()->where('status', Order::STATUS_IN_PROGRESS)->count(),
            'quality_control' => Order::query()->where('status', Order::STATUS_QUALITY_CONTROL)->count(),
            'ready_for_pickup' => Order::query()->where('status', Order::STATUS_READY_FOR_PICKUP)->count(),
        ];

        $pairsInProcess = OrderShoe::query()
            ->whereHas('order', fn ($q) => $q->whereIn('status', Order::ACTIVE_STATUSES))
            ->count();

        $completedPairs = OrderShoe::query()
            ->whereHas('order', fn ($q) => $q->where('status', Order::STATUS_COMPLETED)->whereBetween('completed_at', [$start, $end]))
            ->count();

        $lowStock = Material::query()
            ->where('is_active', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->limit(8)
            ->get();

        $recentOrders = Order::query()
            ->with('customer:id,customer_code,name')
            ->latest()
            ->limit(7)
            ->get();

        // Weekly chart: last 8 weeks (Mon–Sun) pairs intake and completed revenue.
        $weekly = [];
        $weekCursor = now()->startOfWeek(Carbon::MONDAY);
        for ($i = 7; $i >= 0; $i--) {
            $ws = $weekCursor->copy()->subWeeks($i);
            $we = $ws->copy()->endOfWeek(Carbon::SUNDAY);
            $pairs = OrderShoe::query()
                ->whereHas('order', fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED)->whereBetween('created_at', [$ws, $we]))
                ->count();
            $weekly[] = [
                'label' => $ws->format('d/m'),
                'full_label' => 'Minggu '.$ws->format('d/m').'–'.$we->format('d/m'),
                'value' => $pairs,
                'secondary' => Order::query()
                    ->where('status', Order::STATUS_COMPLETED)
                    ->whereBetween('completed_at', [$ws, $we])
                    ->count(),
            ];
        }

        // Monthly chart: last 6 months completed revenue.
        $monthly = [];
        $monthCursor = now()->startOfMonth();
        for ($i = 5; $i >= 0; $i--) {
            $ms = $monthCursor->copy()->subMonthsNoOverflow($i);
            $me = $ms->copy()->endOfMonth();
            $monthly[] = [
                'label' => $ms->copy()->locale('id')->translatedFormat('M'),
                'full_label' => $ms->copy()->locale('id')->translatedFormat('F Y'),
                'value' => round((float) Order::query()
                    ->where('status', Order::STATUS_COMPLETED)
                    ->whereBetween('completed_at', [$ms, $me])
                    ->sum('approved_total'), 2),
                'pairs' => (int) OrderShoe::query()
                    ->whereHas('order', fn ($q) => $q->where('status', Order::STATUS_COMPLETED)->whereBetween('completed_at', [$ms, $me]))
                    ->count(),
            ];
        }

        // Service performance within period (completed orders).
        $serviceRows = OrderService::query()
            ->join('orders', 'orders.id', '=', 'order_services.order_id')
            ->where('orders.status', Order::STATUS_COMPLETED)
            ->whereBetween('orders.completed_at', [$start, $end])
            ->whereIn('order_services.status', OrderService::INCLUDED_STATUSES)
            ->select(
                'order_services.service_name',
                DB::raw('COUNT(order_services.id) as qty'),
                DB::raw('SUM(order_services.price) as revenue')
            )
            ->groupBy('order_services.service_name')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => [
                'service_name' => $row->service_name,
                'qty' => (int) $row->qty,
                'revenue' => round((float) $row->revenue, 2),
            ]);

        // Weekly target progress (actual vs target), with proposal baseline kept separate as reference.
        $weekStart = now()->startOfWeek(Carbon::MONDAY);
        $weekEnd = now()->endOfWeek(Carbon::SUNDAY);
        $weekPairs = OrderShoe::query()
            ->whereHas('order', fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED)->whereBetween('created_at', [$weekStart, $weekEnd]))
            ->count();
        $weekRevenue = round((float) Order::query()
            ->where('status', Order::STATUS_COMPLETED)
            ->whereBetween('completed_at', [$weekStart, $weekEnd])
            ->sum('approved_total'), 2);
        $targetShoes = max(1, (int) setting('target_weekly_shoes', 20));

        return [
            'analytics' => $analytics,
            'pl' => $pl,
            'orders_today' => $ordersToday,
            'queue' => $queue,
            'pairs_in_process' => $pairsInProcess,
            'completed_pairs' => $completedPairs,
            'low_stock' => $lowStock,
            'recent_orders' => $recentOrders,
            'weekly_chart' => $weekly,
            'monthly_chart' => $monthly,
            'service_rows' => $serviceRows,
            'weekly_target' => [
                'start' => $weekStart,
                'end' => $weekEnd,
                'pairs' => $weekPairs,
                'revenue' => $weekRevenue,
                'target_shoes' => $targetShoes,
                'target_revenue' => (float) setting('target_weekly_revenue', 606000),
                'baseline_shoes' => (float) setting('baseline_weekly_shoes', 17),
                'baseline_revenue' => (float) setting('baseline_weekly_revenue', 515000),
                'pct' => min(100, round($weekPairs / $targetShoes * 100, 1)),
            ],
            'customers_total' => Customer::query()->where('is_archived', false)->whereNull('deleted_at')->count(),
            'pending_cash_liability' => round((float) Payment::query()
                ->whereHas('order', fn ($q) => $q->where('status', Order::STATUS_CANCELLED))
                ->get()
                ->sum(fn (Payment $p) => $p->signed_amount), 2),
        ];
    }
}

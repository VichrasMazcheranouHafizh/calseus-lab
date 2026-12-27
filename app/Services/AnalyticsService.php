<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\MaterialUsage;
use App\Models\Order;
use App\Models\OrderService;
use App\Models\OrderShoe;
use App\Models\Payment;
use App\Models\TreatmentRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function __construct(private readonly FinancialReportService $financial) {}

    /**
     * @return array<string, mixed>
     */
    public function forPeriod(Carbon $start, Carbon $end): array
    {
        $nonCancelledInPeriod = Order::query()
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('created_at', [$start, $end]);

        $ordersCount = (clone $nonCancelledInPeriod)->count();
        $shoesCount = OrderShoe::query()
            ->whereHas('order', function ($q) use ($start, $end) {
                $q->where('status', '!=', Order::STATUS_CANCELLED)->whereBetween('created_at', [$start, $end]);
            })
            ->count();

        $pl = $this->financial->profitLoss($start, $end);

        $cashExpenses = (float) Expense::query()
            ->where('is_cash', true)
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');
        $refunds = (float) Payment::query()
            ->where('type', Payment::TYPE_REFUND)
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount');

        // Customer activity (no personal data is returned).
        $perCustomer = (clone $nonCancelledInPeriod)->pluck('customer_id')->countBy();
        $priorCustomers = Order::query()
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->where('created_at', '<', $start)
            ->pluck('customer_id')
            ->unique()
            ->all();
        $activeCustomers = $perCustomer->count();
        $repeatCustomers = $perCustomer->filter(
            fn (int $count, int $customerId) => $count > 1 || in_array($customerId, $priorCustomers, true)
        )->count();
        $newCustomers = $perCustomer->filter(
            fn (int $count, int $customerId) => ! in_array($customerId, $priorCustomers, true)
        )->count();

        // Service performance comes from completed (recognized) orders.
        $completedOrders = Order::query()
            ->where('status', Order::STATUS_COMPLETED)
            ->whereBetween('completed_at', [$start, $end])
            ->with(['orderServices.treatmentRecord.materialUsages'])
            ->get();

        $serviceMap = [];
        foreach ($completedOrders as $order) {
            foreach ($order->orderServices->whereIn('status', OrderService::INCLUDED_STATUSES) as $service) {
                $name = $service->service_name;
                $cost = (float) ($service->treatmentRecord?->materialUsages->sum('total_cost') ?? 0);
                $serviceMap[$name] ??= ['service_name' => $name, 'qty' => 0, 'revenue' => 0.0, 'material_cost' => 0.0];
                $serviceMap[$name]['qty']++;
                $serviceMap[$name]['revenue'] += (float) $service->price;
                $serviceMap[$name]['material_cost'] += $cost;
            }
        }
        $servicePerformance = collect($serviceMap)->map(function (array $row) {
            $row['revenue'] = round($row['revenue'], 2);
            $row['material_cost'] = round($row['material_cost'], 2);
            $row['margin'] = round($row['revenue'] - $row['material_cost'], 2);
            $row['margin_pct'] = $row['revenue'] > 0 ? round($row['margin'] / $row['revenue'] * 100, 1) : null;

            return $row;
        })->sortByDesc('revenue')->values();

        $popularServices = OrderService::query()
            ->join('orders', 'orders.id', '=', 'order_services.order_id')
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('orders.created_at', [$start, $end])
            ->whereIn('order_services.status', [
                OrderService::STATUS_RECOMMENDED,
                OrderService::STATUS_APPROVED,
                OrderService::STATUS_IN_PROGRESS,
                OrderService::STATUS_COMPLETED,
            ])
            ->select(
                'order_services.service_name',
                DB::raw('COUNT(order_services.id) as qty'),
                DB::raw('SUM(order_services.price) as estimated_value')
            )
            ->groupBy('order_services.service_name')
            ->orderByDesc('qty')
            ->limit(6)
            ->get()
            ->map(fn ($row) => [
                'service_name' => $row->service_name,
                'qty' => (int) $row->qty,
                'estimated_value' => round((float) $row->estimated_value, 2),
            ]);

        $materialGroups = MaterialUsage::query()
            ->whereBetween('used_at', [$start, $end])
            ->with('material')
            ->get()
            ->groupBy('material_id')
            ->map(function ($group) {
                $material = $group->first()->material;
                $first = $group->first();

                return [
                    'material_name' => $material?->name ?? 'Bahan dihapus',
                    'unit' => $material?->unit ?? '-',
                    'quantity' => round((float) $group->sum('quantity'), 3),
                    'cost' => round((float) $group->sum('total_cost'), 2),
                    'transactions' => $group->count(),
                ];
            })
            ->sortByDesc('cost')
            ->values();

        $laborSeconds = $this->financial->ownerLaborForPeriod($start, $end)['seconds'];
        $completedServices = TreatmentRecord::query()
            ->where('status', TreatmentRecord::STATUS_COMPLETED)
            ->whereBetween('finished_at', [$start, $end])
            ->count();

        $targetWeekly = (int) setting('target_weekly_shoes', 20);
        $days = max(1, (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1);
        $periodTarget = round($targetWeekly * $days / 7, 1);
        $attainment = $periodTarget > 0 ? round($shoesCount / $periodTarget * 100, 1) : null;

        $cashOut = round($cashExpenses + $refunds, 2);

        return [
            'start' => $start,
            'end' => $end,
            'days' => $days,
            'orders_count' => $ordersCount,
            'shoes_count' => $shoesCount,
            'completed_orders' => $pl['completed_orders'],
            'revenue' => $pl['revenue'],
            'cogs' => $pl['cogs'],
            'gross_profit' => $pl['gross_profit'],
            'gross_margin_pct' => $pl['gross_margin_pct'],
            'operating_expenses' => $pl['total_operating_expenses'],
            'accounting_surplus' => $pl['accounting_surplus'],
            'owner_labor_cost' => $pl['owner_labor_cost'],
            'economic_surplus' => $pl['economic_surplus'],
            'cash_expenses' => $cashOut,
            'active_customers' => $activeCustomers,
            'new_customers' => $newCustomers,
            'repeat_customers' => $repeatCustomers,
            'repeat_rate' => $activeCustomers > 0 ? round($repeatCustomers / $activeCustomers * 100, 1) : null,
            'service_performance' => $servicePerformance,
            'popular_services' => $popularServices,
            'material_usage' => $materialGroups,
            'active_seconds' => $laborSeconds,
            'active_hours' => round($laborSeconds / 3600, 2),
            'completed_services' => $completedServices,
            'minutes_per_service' => $completedServices > 0 ? round($laborSeconds / 60 / $completedServices, 1) : null,
            'target_weekly' => $targetWeekly,
            'period_target' => $periodTarget,
            'target_attainment_pct' => $attainment,
        ];
    }
}

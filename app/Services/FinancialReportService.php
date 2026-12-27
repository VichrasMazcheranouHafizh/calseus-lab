<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\MaterialUsage;
use App\Models\Order;
use App\Models\OrderService;
use App\Models\Payment;
use App\Models\SystemSetting;
use App\Models\WorkLog;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function ownerHourlyRate(): float
    {
        return max(0, (float) setting('owner_hourly_rate', 15000));
    }

    /**
     * @return array<string, mixed>
     */
    public function cashFlow(Carbon $start, Carbon $end): array
    {
        $openingCashRaw = SystemSetting::get('opening_cash_balance');
        if ($openingCashRaw === null || $openingCashRaw === '') {
            return ['available' => false, 'reason' => 'Saldo kas awal belum diatur di Pengaturan.'];
        }

        $openingCash = (float) $openingCashRaw;
        $openingDate = $this->openingDate();
        $lowerBound = $openingDate && $openingDate->lessThan($start) ? $openingDate->copy()->startOfDay() : $start->copy();

        // Net movement between opening date and the day before the period starts.
        $beforeEnd = $start->copy()->subDay()->endOfDay();
        $paymentsBefore = 0.0;
        $expensesBefore = 0.0;
        if ($beforeEnd->greaterThanOrEqualTo($lowerBound)) {
            $paymentsBefore = (float) Payment::query()
                ->whereBetween('paid_at', [$lowerBound, $beforeEnd])
                ->get(['type', 'amount'])
                ->sum(fn (Payment $p) => $p->signed_amount);
            $expensesBefore = (float) Expense::query()
                ->where('is_cash', true)
                ->whereBetween('expense_date', [$lowerBound->toDateString(), $beforeEnd->toDateString()])
                ->sum('amount');
        }
        $cashBeginning = round($openingCash + $paymentsBefore - $expensesBefore, 2);

        $payments = Payment::query()
            ->whereBetween('paid_at', [$start, $end])
            ->get();
        $inflows = round((float) $payments->where('type', Payment::TYPE_PAYMENT)->sum('amount'), 2);
        $refunds = round((float) $payments->where('type', Payment::TYPE_REFUND)->sum('amount'), 2);

        $inflowByMethod = $payments->where('type', Payment::TYPE_PAYMENT)
            ->groupBy('method')
            ->map(fn (Collection $group, string $method) => [
                'label' => Payment::METHODS[$method] ?? ucfirst($method),
                'amount' => round((float) $group->sum('amount'), 2),
            ])->values();

        $outflowGroups = Expense::query()
            ->join('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
            ->where('expenses.is_cash', true)
            ->whereBetween('expenses.expense_date', [$start->toDateString(), $end->toDateString()])
            ->select(
                'expense_categories.name',
                'expense_categories.slug',
                'expense_categories.type',
                DB::raw('SUM(expenses.amount) as total'),
                DB::raw('COUNT(expenses.id) as tx_count')
            )
            ->groupBy('expense_categories.id', 'expense_categories.name', 'expense_categories.slug', 'expense_categories.type')
            ->orderBy('expense_categories.sort_order')
            ->get()
            ->map(fn ($row) => [
                'label' => $row->name,
                'slug' => $row->slug,
                'type' => $row->type,
                'amount' => round((float) $row->total, 2),
                'count' => (int) $row->tx_count,
            ]);

        $expenseOutflow = round((float) $outflowGroups->sum('amount'), 2);
        $outflowsTotal = round($expenseOutflow + $refunds, 2);
        $net = round($inflows - $outflowsTotal, 2);

        return [
            'available' => true,
            'opening_cash' => round($openingCash, 2),
            'opening_date' => $openingDate,
            'cash_beginning' => $cashBeginning,
            'inflows' => $inflows,
            'inflow_by_method' => $inflowByMethod,
            'refunds' => $refunds,
            'outflow_groups' => $outflowGroups,
            'expense_outflow' => $expenseOutflow,
            'outflows_total' => $outflowsTotal,
            'net' => $net,
            'cash_ending' => round($cashBeginning + $net, 2),
            'payments' => $payments->sortByDesc('paid_at')->values(),
            'expenses' => Expense::query()
                ->with(['category', 'supplier'])
                ->where('is_cash', true)
                ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
                ->orderByDesc('expense_date')
                ->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function profitLoss(Carbon $start, Carbon $end): array
    {
        $completedOrders = Order::query()
            ->where('status', Order::STATUS_COMPLETED)
            ->whereBetween('completed_at', [$start, $end]);
        $orderCount = (clone $completedOrders)->count();
        $revenue = round((float) (clone $completedOrders)->sum('approved_total'), 2);

        $cogs = round((float) MaterialUsage::query()
            ->join('treatment_records', 'treatment_records.id', '=', 'material_usages.treatment_record_id')
            ->join('order_services', 'order_services.id', '=', 'treatment_records.order_service_id')
            ->join('orders', 'orders.id', '=', 'order_services.order_id')
            ->where('orders.status', Order::STATUS_COMPLETED)
            ->whereBetween('orders.completed_at', [$start, $end])
            ->sum('material_usages.total_cost'), 2);

        $grossProfit = round($revenue - $cogs, 2);

        $expenseGroups = $this->operatingExpenseGroups($start, $end);
        $operatingExpenses = round((float) $expenseGroups->sum('amount'), 2);

        $writeoffCancelled = round((float) MaterialUsage::query()
            ->join('treatment_records', 'treatment_records.id', '=', 'material_usages.treatment_record_id')
            ->join('order_services', 'order_services.id', '=', 'treatment_records.order_service_id')
            ->join('orders', 'orders.id', '=', 'order_services.order_id')
            ->where('orders.status', Order::STATUS_CANCELLED)
            ->whereBetween('orders.cancelled_at', [$start, $end])
            ->sum('material_usages.total_cost'), 2);

        $depreciation = $this->depreciationForPeriod($start, $end);
        $totalOperating = round($operatingExpenses + $writeoffCancelled + $depreciation, 2);
        $accountingSurplus = round($grossProfit - $totalOperating, 2);

        $labor = $this->ownerLaborForPeriod($start, $end);
        $economicSurplus = round($accountingSurplus - $labor['cost'], 2);

        return [
            'start' => $start,
            'end' => $end,
            'completed_orders' => $orderCount,
            'revenue' => $revenue,
            'revenue_by_service' => $this->serviceRowsForOrders(
                (clone $completedOrders)->with('orderServices')->get()
            ),
            'cogs' => $cogs,
            'gross_profit' => $grossProfit,
            'gross_margin_pct' => $revenue > 0 ? round($grossProfit / $revenue * 100, 1) : null,
            'expense_groups' => $expenseGroups,
            'operating_expenses' => $operatingExpenses,
            'writeoff_cancelled' => $writeoffCancelled,
            'depreciation' => $depreciation,
            'total_operating_expenses' => $totalOperating,
            'accounting_surplus' => $accountingSurplus,
            'owner_labor_seconds' => $labor['seconds'],
            'owner_labor_hours' => $labor['hours'],
            'owner_labor_cost' => $labor['cost'],
            'hourly_rate' => $labor['rate'],
            'economic_surplus' => $economicSurplus,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function cogsReport(Carbon $start, Carbon $end): array
    {
        $orders = Order::query()
            ->where('status', Order::STATUS_COMPLETED)
            ->whereBetween('completed_at', [$start, $end])
            ->with(['customer', 'shoes', 'orderServices.treatmentRecord.materialUsages.material'])
            ->orderBy('completed_at')
            ->get();

        $rows = [];
        $summary = [];
        foreach ($orders as $order) {
            foreach ($order->orderServices->whereIn('status', OrderService::INCLUDED_STATUSES) as $service) {
                $shoe = $order->shoes->firstWhere('id', $service->order_shoe_id);
                $usages = $service->treatmentRecord?->materialUsages ?? collect();
                $cost = round((float) $usages->sum('total_cost'), 2);
                $price = (float) $service->price;
                $margin = round($price - $cost, 2);
                $rows[] = [
                    'order_number' => $order->order_number,
                    'completed_at' => $order->completed_at,
                    'customer_code' => $order->customer?->customer_code ?? '—',
                    'shoe' => $shoe ? 'Sepatu #'.$shoe->shoe_number : '—',
                    'service_name' => $service->service_name,
                    'price' => $price,
                    'material_cost' => $cost,
                    'margin' => $margin,
                    'margin_pct' => $price > 0 ? round($margin / $price * 100, 1) : null,
                ];

                $name = $service->service_name;
                $summary[$name] ??= ['service_name' => $name, 'qty' => 0, 'revenue' => 0.0, 'cost' => 0.0, 'margin' => 0.0];
                $summary[$name]['qty']++;
                $summary[$name]['revenue'] += $price;
                $summary[$name]['cost'] += $cost;
                $summary[$name]['margin'] += $margin;
            }
        }

        $summary = collect($summary)->map(function (array $row) {
            $row['revenue'] = round($row['revenue'], 2);
            $row['cost'] = round($row['cost'], 2);
            $row['margin'] = round($row['margin'], 2);
            $row['margin_pct'] = $row['revenue'] > 0 ? round($row['margin'] / $row['revenue'] * 100, 1) : null;

            return $row;
        })->sortByDesc('revenue')->values();

        return [
            'rows' => $rows,
            'summary' => $summary,
            'total_revenue' => round((float) $summary->sum('revenue'), 2),
            'total_cost' => round((float) $summary->sum('cost'), 2),
            'total_margin' => round((float) $summary->sum('margin'), 2),
            'total_qty' => (int) $summary->sum('qty'),
            'unallocated_material_cost' => round((float) MaterialUsage::query()
                ->join('treatment_records', 'treatment_records.id', '=', 'material_usages.treatment_record_id')
                ->join('order_services', 'order_services.id', '=', 'treatment_records.order_service_id')
                ->join('orders', 'orders.id', '=', 'order_services.order_id')
                ->where('orders.status', Order::STATUS_COMPLETED)
                ->whereBetween('orders.completed_at', [$start, $end])
                ->whereNotIn('order_services.status', OrderService::INCLUDED_STATUSES)
                ->sum('material_usages.total_cost'), 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function revenueByService(Carbon $start, Carbon $end): array
    {
        $orders = Order::query()
            ->where('status', Order::STATUS_COMPLETED)
            ->whereBetween('completed_at', [$start, $end])
            ->with('orderServices')
            ->get();
        $rows = $this->serviceRowsForOrders($orders);
        $total = round((float) $rows->sum('revenue'), 2);

        return [
            'rows' => $rows->map(function (array $row) use ($total) {
                $row['share_pct'] = $total > 0 ? round($row['revenue'] / $total * 100, 1) : 0.0;

                return $row;
            }),
            'total_revenue' => $total,
            'total_qty' => (int) $rows->sum('qty'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function expenseReport(Carbon $start, Carbon $end): array
    {
        $expenses = Expense::query()
            ->with(['category', 'supplier', 'material'])
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        $groups = $expenses->groupBy(fn (Expense $e) => $e->category?->name ?? 'Tanpa kategori')
            ->map(function (Collection $group, string $name) {
                $first = $group->first();

                return [
                    'name' => $name,
                    'slug' => $first->category?->slug,
                    'type' => $first->category?->type ?? ExpenseCategory::TYPE_EXPENSE,
                    'type_label' => $first->category?->typeLabel() ?? '-',
                    'count' => $group->count(),
                    'amount' => round((float) $group->sum('amount'), 2),
                ];
            })->sortByDesc('amount')->values();

        return [
            'expenses' => $expenses,
            'groups' => $groups,
            'total' => round((float) $expenses->sum('amount'), 2),
            'total_cash' => round((float) $expenses->where('is_cash', true)->sum('amount'), 2),
            'total_non_cash' => round((float) $expenses->where('is_cash', false)->sum('amount'), 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function monthlyReport(Carbon $start, Carbon $end, int $maxMonths = 24): array
    {
        $cursor = $end->copy()->startOfMonth();
        $earliest = $start->copy()->startOfMonth();
        $months = [];
        while ($cursor->greaterThanOrEqualTo($earliest) && count($months) < $maxMonths) {
            $months[] = $cursor->copy();
            $cursor->subMonthNoOverflow();
        }
        $months = array_reverse($months);

        $rows = [];
        foreach ($months as $monthStart) {
            $monthEnd = $monthStart->copy()->endOfMonth();
            $pl = $this->profitLoss($monthStart, $monthEnd);
            $cf = $this->cashFlow($monthStart, $monthEnd);
            $shoes = (int) Order::query()
                ->where('status', Order::STATUS_COMPLETED)
                ->whereBetween('completed_at', [$monthStart, $monthEnd])
                ->join('order_shoes', 'order_shoes.order_id', '=', 'orders.id')
                ->count('order_shoes.id');
            $rows[] = [
                'month' => $monthStart->format('Y-m'),
                'label' => $monthStart->copy()->locale('id')->translatedFormat('M Y'),
                'orders' => $pl['completed_orders'],
                'shoes' => $shoes,
                'revenue' => $pl['revenue'],
                'cogs' => $pl['cogs'],
                'gross_profit' => $pl['gross_profit'],
                'operating_expenses' => $pl['total_operating_expenses'],
                'accounting_surplus' => $pl['accounting_surplus'],
                'owner_labor_cost' => $pl['owner_labor_cost'],
                'economic_surplus' => $pl['economic_surplus'],
                'cash_in' => $cf['available'] ? $cf['inflows'] : null,
                'cash_out' => $cf['available'] ? $cf['outflows_total'] : null,
                'net_cash' => $cf['available'] ? $cf['net'] : null,
            ];
        }

        return [
            'rows' => $rows,
            'totals' => [
                'orders' => array_sum(array_column($rows, 'orders')),
                'shoes' => array_sum(array_column($rows, 'shoes')),
                'revenue' => round(array_sum(array_column($rows, 'revenue')), 2),
                'cogs' => round(array_sum(array_column($rows, 'cogs')), 2),
                'gross_profit' => round(array_sum(array_column($rows, 'gross_profit')), 2),
                'operating_expenses' => round(array_sum(array_column($rows, 'operating_expenses')), 2),
                'accounting_surplus' => round(array_sum(array_column($rows, 'accounting_surplus')), 2),
                'owner_labor_cost' => round(array_sum(array_column($rows, 'owner_labor_cost')), 2),
                'economic_surplus' => round(array_sum(array_column($rows, 'economic_surplus')), 2),
                'cash_in' => round(array_sum(array_map(fn ($r) => $r['cash_in'] ?? 0, $rows)), 2),
                'cash_out' => round(array_sum(array_map(fn ($r) => $r['cash_out'] ?? 0, $rows)), 2),
                'net_cash' => round(array_sum(array_map(fn ($r) => $r['net_cash'] ?? 0, $rows)), 2),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function balanceSheet(Carbon $asOf, ?Carbon $openingDate = null): array
    {
        $reasons = [];
        $validated = SystemSetting::get('opening_balance_validated', '0') === '1';
        if (! $validated) {
            $reasons[] = 'Saldo awal aset, kewajiban, dan ekuitas belum diinput dan divalidasi di Pengaturan.';
        }
        $openingDate = $openingDate ?: $this->openingDate();
        if (! $openingDate) {
            $reasons[] = 'Tanggal saldo awal belum diatur.';
        }
        foreach (['opening_cash_balance' => 'Saldo kas awal', 'opening_liabilities' => 'Kewajiban awal', 'opening_equity' => 'Ekuitas awal'] as $key => $label) {
            $raw = SystemSetting::get($key);
            if ($raw === null || $raw === '' || ! is_numeric($raw)) {
                $reasons[] = $label.' belum diisi.';
            }
        }
        if ($reasons !== [] || ! $openingDate) {
            return ['available' => false, 'reasons' => array_values(array_unique($reasons))];
        }

        $asOf = $asOf->copy()->endOfDay();
        $openStart = $openingDate->copy()->startOfDay();
        $openCash = (float) SystemSetting::get('opening_cash_balance');
        $openLiabilities = (float) SystemSetting::get('opening_liabilities');
        $openEquity = (float) SystemSetting::get('opening_equity');

        $payments = Payment::query()
            ->whereBetween('paid_at', [$openStart, $asOf])
            ->get(['order_id', 'type', 'amount', 'paid_at']);
        $netPayments = (float) $payments->sum(fn (Payment $p) => $p->signed_amount);
        $cashExpenses = (float) Expense::query()
            ->where('is_cash', true)
            ->whereBetween('expense_date', [$openStart->toDateString(), $asOf->toDateString()])
            ->sum('amount');

        $cash = round($openCash + $netPayments - $cashExpenses, 2);
        $inventory = $this->inventory->stockValueAsOf($asOf);
        $equipment = round((float) Asset::query()->get()->sum(fn (Asset $asset) => $asset->bookValue($asOf)), 2);

        $wip = round((float) MaterialUsage::query()
            ->join('treatment_records', 'treatment_records.id', '=', 'material_usages.treatment_record_id')
            ->join('order_services', 'order_services.id', '=', 'treatment_records.order_service_id')
            ->join('orders', 'orders.id', '=', 'order_services.order_id')
            ->whereBetween('material_usages.used_at', [$openStart, $asOf])
            ->where(function ($q) use ($asOf) {
                $q->whereNull('orders.completed_at')->orWhere('orders.completed_at', '>', $asOf);
            })
            ->where(function ($q) use ($asOf) {
                $q->whereNull('orders.cancelled_at')->orWhere('orders.cancelled_at', '>', $asOf);
            })
            ->sum('material_usages.total_cost'), 2);

        $orders = Order::query()
            ->where('created_at', '<=', $asOf)
            ->get(['id', 'status', 'approved_total', 'completed_at', 'cancelled_at']);
        $paymentsByOrder = $payments->groupBy('order_id');
        $receivable = 0.0;
        $customerDeposits = 0.0;
        foreach ($orders as $order) {
            $paid = (float) ($paymentsByOrder->get($order->id)?->sum(fn (Payment $p) => $p->signed_amount) ?? 0);
            $recognized = ($order->completed_at && $order->completed_at->lessThanOrEqualTo($asOf))
                ? (float) $order->approved_total
                : 0.0;
            $diff = $recognized - $paid;
            if ($diff > 0) {
                $receivable += $diff;
            } elseif ($diff < 0) {
                $customerDeposits += -$diff;
            }
        }
        $receivable = round($receivable, 2);
        $customerDeposits = round($customerDeposits, 2);

        $pl = $this->profitLoss($openStart, $asOf);
        $retained = $pl['accounting_surplus'];

        $totalAssets = round($cash + $inventory + $wip + $receivable + $equipment, 2);
        $liabilities = round($openLiabilities + $customerDeposits, 2);
        $equity = round($openEquity + $retained, 2);
        $totalClaims = round($liabilities + $equity, 2);
        $difference = round($totalAssets - $totalClaims, 2);

        return [
            'available' => true,
            'as_of' => $asOf,
            'opening_date' => $openStart,
            'assets' => [
                'cash' => $cash,
                'inventory' => $inventory,
                'work_in_progress' => $wip,
                'receivable' => $receivable,
                'equipment_net' => $equipment,
            ],
            'total_assets' => $totalAssets,
            'liabilities' => [
                'opening_liabilities' => round($openLiabilities, 2),
                'customer_deposits' => $customerDeposits,
            ],
            'total_liabilities' => $liabilities,
            'equity' => [
                'opening_equity' => round($openEquity, 2),
                'retained_surplus' => $retained,
            ],
            'total_equity' => $equity,
            'total_liabilities_and_equity' => $totalClaims,
            'difference' => $difference,
            'balanced' => abs($difference) < 0.01,
            'cumulative_revenue' => $pl['revenue'],
            'cumulative_cogs' => $pl['cogs'],
            'cumulative_expenses' => $pl['total_operating_expenses'],
        ];
    }

    /**
     * @return array{valid: bool, difference: float, total_assets: float, total_claims: float, inventory: float, equipment: float}
     */
    public function openingValidation(float $cash, float $liabilities, float $equity, Carbon $date): array
    {
        $asOf = $date->copy()->endOfDay();
        $inventory = $this->inventory->stockValueAsOf($asOf);
        $equipment = round((float) Asset::query()->get()->sum(fn (Asset $asset) => $asset->bookValue($asOf)), 2);
        $totalAssets = round($cash + $inventory + $equipment, 2);
        $totalClaims = round($liabilities + $equity, 2);
        $difference = round($totalAssets - $totalClaims, 2);

        return [
            'valid' => abs($difference) < 0.01,
            'difference' => $difference,
            'total_assets' => $totalAssets,
            'total_claims' => $totalClaims,
            'inventory' => $inventory,
            'equipment' => $equipment,
        ];
    }

    /**
     * @return array{seconds: int, hours: float, rate: float, cost: float}
     */
    public function ownerLaborForPeriod(Carbon $start, Carbon $end): array
    {
        $logs = WorkLog::query()
            ->where('started_at', '<=', $end)
            ->where(function ($q) use ($start) {
                $q->whereNull('ended_at')->orWhere('ended_at', '>=', $start);
            })
            ->get(['started_at', 'ended_at']);

        $seconds = 0;
        $now = now();
        foreach ($logs as $log) {
            $effectiveEnd = $log->ended_at ?? $now;
            if ($effectiveEnd->greaterThan($end)) {
                $effectiveEnd = $end->copy();
            }
            $effectiveStart = $log->started_at->greaterThan($start) ? $log->started_at->copy() : $start->copy();
            if ($effectiveEnd->greaterThan($effectiveStart)) {
                $seconds += (int) $effectiveStart->diffInSeconds($effectiveEnd, false);
            }
        }
        $rate = $this->ownerHourlyRate();
        $hours = round($seconds / 3600, 2);

        return [
            'seconds' => $seconds,
            'hours' => $hours,
            'rate' => $rate,
            'cost' => round($seconds / 3600 * $rate, 2),
        ];
    }

    public function depreciationForPeriod(Carbon $start, Carbon $end): float
    {
        $dayBefore = $start->copy()->subDay();
        $total = 0.0;
        foreach (Asset::query()->get() as $asset) {
            $total += $asset->accumulatedDepreciation($end) - $asset->accumulatedDepreciation($dayBefore);
        }

        return round($total, 2);
    }

    public function openingDate(): ?Carbon
    {
        $raw = SystemSetting::get('opening_balance_date');
        if (blank($raw)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('Y-m-d', (string) $raw)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function operatingExpenseGroups(Carbon $start, Carbon $end): Collection
    {
        return Expense::query()
            ->join('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
            ->where('expense_categories.type', ExpenseCategory::TYPE_EXPENSE)
            ->whereBetween('expenses.expense_date', [$start->toDateString(), $end->toDateString()])
            ->select(
                'expense_categories.name',
                'expense_categories.slug',
                DB::raw('SUM(expenses.amount) as amount'),
                DB::raw('COUNT(expenses.id) as tx_count')
            )
            ->groupBy('expense_categories.id', 'expense_categories.name', 'expense_categories.slug', 'expense_categories.sort_order')
            ->orderBy('expense_categories.sort_order')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->name,
                'slug' => $row->slug,
                'amount' => round((float) $row->amount, 2),
                'count' => (int) $row->tx_count,
            ]);
    }

    private function serviceRowsForOrders(Collection $orders): Collection
    {
        $summary = [];
        foreach ($orders as $order) {
            foreach ($order->orderServices->whereIn('status', OrderService::INCLUDED_STATUSES) as $service) {
                $name = $service->service_name;
                $summary[$name] ??= ['service_name' => $name, 'service_code' => $service->service_code, 'qty' => 0, 'revenue' => 0.0];
                $summary[$name]['qty']++;
                $summary[$name]['revenue'] += (float) $service->price;
            }
        }

        return collect($summary)
            ->map(function (array $row) {
                $row['revenue'] = round($row['revenue'], 2);
                $row['avg_price'] = $row['qty'] > 0 ? round($row['revenue'] / $row['qty'], 2) : 0.0;

                return $row;
            })
            ->sortByDesc('revenue')
            ->values();
    }
}

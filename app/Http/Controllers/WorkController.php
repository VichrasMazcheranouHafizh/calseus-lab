<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderService;
use App\Models\OrderShoe;
use App\Models\WorkLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'in_progress');
        $allowed = ['approved', 'in_progress', 'quality_control', 'recent'];
        if (! in_array($tab, $allowed, true)) {
            $tab = 'in_progress';
        }

        $query = Order::query()
            ->with(['customer:id,customer_code,name', 'shoes.passport', 'shoes.orderServices.treatmentRecord', 'shoes.orderServices'])
            ->withCount('shoes');

        if ($tab === 'recent') {
            $query->where('status', Order::STATUS_COMPLETED)->latest('completed_at');
        } elseif ($tab === 'approved') {
            $query->where('status', Order::STATUS_APPROVED)->oldest('approved_at');
        } elseif ($tab === 'quality_control') {
            $query->where('status', Order::STATUS_QUALITY_CONTROL)->oldest('submitted_to_qc_at');
        } else {
            $query->where('status', Order::STATUS_IN_PROGRESS)->oldest('started_at');
        }

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', '%'.$search.'%')
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', '%'.$search.'%'));
            });
        }

        $counts = [
            'approved' => Order::query()->where('status', Order::STATUS_APPROVED)->count(),
            'in_progress' => Order::query()->where('status', Order::STATUS_IN_PROGRESS)->count(),
            'quality_control' => Order::query()->where('status', Order::STATUS_QUALITY_CONTROL)->count(),
            'recent' => Order::query()->where('status', Order::STATUS_COMPLETED)->where('completed_at', '>=', now()->subDays(14))->count(),
        ];

        $myRunningLog = WorkLog::query()->with('treatment.orderService', 'order')->where('operator_id', $request->user()->id)->whereNull('ended_at')->first();

        return view('work.index', [
            'orders' => $query->paginate(10)->withQueryString(),
            'tab' => $tab,
            'counts' => $counts,
            'search' => $search ?? '',
            'myRunningLog' => $myRunningLog,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $order->load([
            'customer',
            'shoes.inspection',
            'shoes.passport',
            'shoes.orderServices.service',
            'shoes.orderServices.treatmentRecord.operator',
            'shoes.orderServices.treatmentRecord.workLogs',
            'shoes.orderServices.treatmentRecord.completions',
            'shoes.orderServices.treatmentRecord.materialUsages',
            'orderServices.treatmentRecord',
            'orderServices.service',
        ]);

        $included = $order->orderServices->whereIn('status', OrderService::INCLUDED_STATUSES);
        $totalServices = $included->count();
        $doneServices = $included->filter(fn (OrderService $s) => $s->treatmentRecord?->isCompleted())->count();

        $missingAfterDocs = $order->shoes->filter(fn (OrderShoe $s) => $included->where('order_shoe_id', $s->id)->isNotEmpty()
            && ! ($s->passport && $s->passport->isAfterDocumented()));

        $runningLogs = WorkLog::query()->with(['orderService', 'operator', 'shoe'])->where('order_id', $order->id)->whereNull('ended_at')->get();

        return view('work.show', [
            'order' => $order,
            'included' => $included,
            'totalServices' => $totalServices,
            'doneServices' => $doneServices,
            'missingAfterDocs' => $missingAfterDocs,
            'runningLogs' => $runningLogs,
        ]);
    }
}

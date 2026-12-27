<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\AdditionalServiceRequest;
use App\Http\Requests\AddShoeRequest;
use App\Http\Requests\ApproveOrderRequest;
use App\Http\Requests\OrderActionRequest;
use App\Http\Requests\RecommendationRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderService;
use App\Models\OrderShoe;
use App\Models\Service;
use App\Models\WorkLog;
use App\Services\OrderWorkflowService;
use App\Services\PdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderWorkflowService $workflow,
        private readonly PdfService $pdf,
    ) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $query = Order::query()->with(['customer:id,customer_code,name,whatsapp', 'payments'])->withCount(['shoes', 'orderServices']);

        if ($status === 'active') {
            $query->whereIn('status', Order::ACTIVE_STATUSES);
        } elseif ($status === 'queue') {
            $query->whereIn('status', [Order::STATUS_NEW, Order::STATUS_INSPECTION, Order::STATUS_WAITING_APPROVAL]);
        } elseif ($status !== '' && array_key_exists($status, Order::STATUS_LABELS)) {
            $query->where('status', $status);
        }
        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', '%'.$search.'%')
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', '%'.$search.'%')->orWhere('whatsapp', 'like', '%'.$search.'%'))
                    ->orWhereHas('shoes', fn ($s) => $s->where('brand', 'like', '%'.$search.'%')->orWhere('shoe_type', 'like', '%'.$search.'%'));
            });
        }
        if ($from = $request->query('from')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('created_at', '<=', $to);
        }
        if ($request->query('unpaid') === '1') {
            $query->whereIn('status', Order::ACTIVE_STATUSES)
                ->whereNotNull('approved_total')
                ->whereRaw('approved_total > COALESCE((SELECT SUM(CASE WHEN type = ? THEN -amount ELSE amount END) FROM payments WHERE payments.order_id = orders.id), 0) + 0.009', ['refund']);
        }

        $counts = Order::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('orders.index', [
            'orders' => $query->latest()->paginate(12)->withQueryString(),
            'counts' => $counts,
            'totalAll' => (int) $counts->sum(),
            'filters' => [
                'status' => $status,
                'q' => $search ?? '',
                'from' => (string) $request->query('from', ''),
                'to' => (string) $request->query('to', ''),
                'unpaid' => $request->query('unpaid') === '1',
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $customers = Customer::query()
            ->where('is_archived', false)
            ->orderBy('name')
            ->get(['id', 'customer_code', 'name', 'whatsapp']);

        return view('orders.create', [
            'customers' => $customers,
            'selectedCustomerId' => $request->query('customer_id'),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = $this->workflow->createOrder($request->validated(), $request->user());

        return redirect()->route('orders.show', $order)
            ->with('success', 'Pesanan '.$order->order_number.' dibuat. Lanjutkan inspeksi dan unggah foto before.');
    }

    public function show(Request $request, Order $order): View
    {
        $order->load([
            'customer',
            'creator',
            'completer',
            'payments.recorder',
            'shoes.inspection.inspector',
            'shoes.passport.photos',
            'shoes.passport.finalOperator',
            'shoes.passport.qualityChecks.checker',
            'shoes.orderServices.service',
            'shoes.orderServices.treatmentRecord.completions',
            'shoes.orderServices.treatmentRecord.workLogs.operator',
            'shoes.orderServices.treatmentRecord.materialUsages.material',
            'orderServices.treatmentRecord',
        ]);

        $included = $order->orderServices->whereIn('status', OrderService::INCLUDED_STATUSES);
        $pendingApproval = $order->orderServices
            ->where('status', OrderService::STATUS_RECOMMENDED)
            ->where('approval_batch', $order->approval_round)
            ->values();

        $shoeReadiness = [];
        foreach ($order->shoes as $shoe) {
            $shoeIncluded = $included->where('order_shoe_id', $shoe->id);
            $shoeReadiness[$shoe->id] = [
                'inspection_missing' => ! $shoe->inspection,
                'before_photo_missing' => ! $shoe->passport || $shoe->passport->beforePhotos()->doesntExist(),
                'recommendation_missing' => ! $shoe->orderServices->contains(fn (OrderService $s) => in_array($s->status, [
                    OrderService::STATUS_RECOMMENDED,
                    OrderService::STATUS_APPROVED,
                    OrderService::STATUS_IN_PROGRESS,
                    OrderService::STATUS_COMPLETED,
                ], true)),
                'has_included' => $shoeIncluded->isNotEmpty(),
                'after_documented' => (bool) $shoe->passport?->isAfterDocumented(),
                'services_done' => $shoeIncluded->every(fn (OrderService $s) => $s->treatmentRecord && $s->treatmentRecord->isCompleted()),
            ];
        }

        $allInspected = $order->shoes->every(fn (OrderShoe $s) => (bool) $s->inspection);
        $allBeforePhotos = $order->shoes->every(fn (OrderShoe $s) => $s->passport && $s->passport->beforePhotos->isNotEmpty());
        $allHaveRecommendation = $order->shoes->every(fn (OrderShoe $s) => $s->orderServices->contains(fn (OrderService $sv) => in_array($sv->status, [
            OrderService::STATUS_RECOMMENDED, OrderService::STATUS_APPROVED, OrderService::STATUS_IN_PROGRESS, OrderService::STATUS_COMPLETED,
        ], true)));

        $submittedToQc = $order->submitted_to_qc_at;
        $incompleteServices = $included->filter(fn (OrderService $s) => ! $s->treatmentRecord || ! $s->treatmentRecord->isCompleted());
        $missingAfterDocs = $order->shoes->filter(fn (OrderShoe $s) => $included->where('order_shoe_id', $s->id)->isNotEmpty()
            && ! ($s->passport && $s->passport->isAfterDocumented()));

        $timeline = ActivityLog::query()
            ->with('user:id,name')
            ->where('subject_type', 'Order')
            ->where('subject_id', $order->id)
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $runningLogs = WorkLog::query()
            ->with(['orderService', 'operator'])
            ->where('order_id', $order->id)
            ->whereNull('ended_at')
            ->get();

        return view('orders.show', [
            'order' => $order,
            'included' => $included,
            'pendingApproval' => $pendingApproval,
            'shoeReadiness' => $shoeReadiness,
            'allInspected' => $allInspected,
            'allBeforePhotos' => $allBeforePhotos,
            'allHaveRecommendation' => $allHaveRecommendation,
            'incompleteServices' => $incompleteServices,
            'missingAfterDocs' => $missingAfterDocs,
            'timeline' => $timeline,
            'runningLogs' => $runningLogs,
            'activeServices' => Service::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'isLockedForApproval' => in_array($order->status, [Order::STATUS_NEW, Order::STATUS_INSPECTION, Order::STATUS_WAITING_APPROVAL], true),
        ]);
    }

    public function addShoe(AddShoeRequest $request, Order $order): RedirectResponse
    {
        $this->workflow->addShoe($order, $request->validated(), $request->user());

        return back()->with('success', 'Sepatu berhasil ditambahkan ke pesanan.');
    }

    public function storeRecommendation(RecommendationRequest $request, Order $order, OrderShoe $shoe): RedirectResponse
    {
        if ($shoe->order_id !== $order->id) {
            abort(404);
        }
        $this->workflow->addRecommendation($shoe, $request->validated(), $request->user());

        return back()->with('success', 'Rekomendasi layanan ditambahkan.');
    }

    public function destroyRecommendation(Order $order, OrderService $orderService): RedirectResponse
    {
        if ($orderService->order_id !== $order->id) {
            abort(404);
        }
        $this->workflow->removeRecommendation($orderService, request()->user());

        return back()->with('success', 'Rekomendasi layanan dihapus.');
    }

    public function submitForApproval(Order $order): RedirectResponse
    {
        $this->workflow->submitForApproval($order, request()->user());

        return back()->with('success', 'Pesanan diajukan untuk persetujuan pelanggan.');
    }

    public function approve(ApproveOrderRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();
        $this->workflow->approve($order, $data['decisions'], $data['approver_name'], $data['approval_notes'] ?? null, $request->user());

        return back()->with('success', 'Keputusan persetujuan pelanggan berhasil disimpan.');
    }

    public function addAdditionalService(AdditionalServiceRequest $request, Order $order, OrderShoe $shoe): RedirectResponse
    {
        if ($shoe->order_id !== $order->id) {
            abort(404);
        }
        $this->workflow->addAdditionalService($order, $shoe, $request->validated(), $request->user());

        return back()->with('success', 'Layanan tambahan diajukan. Catat persetujuan pelanggan sebelum pengerjaan dilanjutkan.');
    }

    public function startWork(Order $order): RedirectResponse
    {
        $this->workflow->startWork($order, request()->user());

        return back()->with('success', 'Pengerjaan dimulai. Checklist SOP dan timer kerja sudah tersedia.');
    }

    public function submitToQc(Order $order): RedirectResponse
    {
        $this->workflow->submitToQc($order, request()->user());

        return back()->with('success', 'Pesanan diajukan ke Quality Control.');
    }

    public function rework(Order $order): RedirectResponse
    {
        $this->workflow->rework($order, request()->user());

        return redirect()->route('work.show', $order)->with('success', 'Pesanan dikembalikan ke tahap pengerjaan untuk perbaikan.');
    }

    public function complete(Order $order): RedirectResponse
    {
        $this->workflow->complete($order, request()->user());

        return back()->with('success', 'Pesanan selesai dan telah diserahkan kepada pelanggan.');
    }

    public function cancel(OrderActionRequest $request, Order $order): RedirectResponse
    {
        $this->workflow->cancel($order, $request->validated()['cancellation_reason'], $request->user());

        return back()->with('success', 'Pesanan dibatalkan. Pembayaran yang sudah diterima tetap tercatat sebagai kewajiban hingga dikembalikan.');
    }

    public function updateSchedule(OrderActionRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();
        $this->workflow->updateSchedule(
            $order,
            $data['estimated_completion_date'] ?? null,
            $data['customer_notes'] ?? null,
            $data['internal_notes'] ?? null,
            $request->user()
        );

        return back()->with('success', 'Jadwal dan catatan pesanan diperbarui.');
    }

    public function invoice(Order $order): View
    {
        $order->load(['customer', 'shoes', 'orderServices', 'payments.recorder']);
        abort_if($order->approved_total === null && $order->status !== Order::STATUS_COMPLETED, 404, 'Invoice belum tersedia sebelum persetujuan pelanggan.');

        return view('orders.invoice', ['order' => $order]);
    }

    public function invoicePdf(Order $order): Response
    {
        $order->load(['customer', 'shoes', 'orderServices', 'payments.recorder']);
        if ($order->approved_total === null && $order->status !== Order::STATUS_COMPLETED) {
            throw new BusinessRuleException('Invoice belum tersedia sebelum persetujuan pelanggan.');
        }

        return $this->pdf->invoice($order)->download('Invoice-'.$order->order_number.'.pdf');
    }
}

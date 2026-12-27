<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\CustomerApprovalRequest;
use App\Http\Requests\CustomerOrderClarificationRequest;
use App\Models\Order;
use App\Models\OrderService;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\CustomerNotificationService;
use App\Services\OrderWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function __construct(
        private readonly OrderWorkflowService $workflow,
        private readonly CustomerNotificationService $notifications,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $filter = (string) $request->query('status', 'all');
        $query = Order::query()
            ->where('customer_id', $request->user()->customer_id)
            ->withCount('shoes')
            ->with(['orderServices', 'payments'])
            ->latest();
        match ($filter) {
            'waiting' => $query->whereIn('status', [Order::STATUS_NEW, Order::STATUS_INSPECTION, Order::STATUS_WAITING_APPROVAL]),
            'in_progress' => $query->whereIn('status', [Order::STATUS_APPROVED, Order::STATUS_IN_PROGRESS, Order::STATUS_QUALITY_CONTROL]),
            'ready' => $query->where('status', Order::STATUS_READY_FOR_PICKUP),
            'completed' => $query->where('status', Order::STATUS_COMPLETED),
            'cancelled' => $query->where('status', Order::STATUS_CANCELLED),
            default => null,
        };

        return view('portal.orders.index', [
            'orders' => $query->paginate(12)->withQueryString(),
            'filter' => $filter,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $order = $this->ownedOrder($request->user(), $order->id);
        $order->load([
            'shoes.inspection',
            'shoes.passport.photos',
            'shoes.passport.qualityChecks',
            'shoes.orderServices.treatmentRecord',
            'orderServices',
            'payments',
        ]);

        return view('portal.orders.detail', [
            'order' => $order,
            'timeline' => $this->timeline($order),
            'pendingServices' => $order->orderServices
                ->where('status', OrderService::STATUS_RECOMMENDED)
                ->where('approval_batch', $order->approval_round)
                ->values(),
        ]);
    }

    public function approve(CustomerApprovalRequest $request, Order $order): RedirectResponse
    {
        $order = $this->ownedOrder($request->user(), $order->id);
        if ($order->status !== Order::STATUS_WAITING_APPROVAL) {
            throw new BusinessRuleException('Pesanan ini belum meminta persetujuan atau sudah diputuskan.');
        }
        $pendingIds = $order->orderServices()
            ->where('status', OrderService::STATUS_RECOMMENDED)
            ->where('approval_batch', $order->approval_round)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->sort()
            ->values();
        $submittedIds = collect(array_keys($request->validated('decisions')))
            ->map(fn ($id) => (string) $id)
            ->sort()
            ->values();
        if ($pendingIds->isEmpty() || $pendingIds->all() !== $submittedIds->all()) {
            throw new BusinessRuleException('Keputusan harus mencakup tepat seluruh rekomendasi yang menunggu.');
        }

        $this->workflow->approve(
            $order,
            $request->validated('decisions'),
            $request->user()->name,
            $request->validated('approval_notes'),
            $request->user(),
        );
        $this->logger->log('customer.approval_recorded', 'Persetujuan pelanggan dicatat pada '.$order->order_number.'.', $order);

        return back()->with('success', 'Keputusan rekomendasi Anda tersimpan.');
    }

    public function clarify(CustomerOrderClarificationRequest $request, Order $order): RedirectResponse
    {
        $order = $this->ownedOrder($request->user(), $order->id);
        if ($order->status !== Order::STATUS_WAITING_APPROVAL) {
            throw new BusinessRuleException('Pertanyaan hanya dapat dikirim saat pesanan menunggu persetujuan.');
        }
        $hasPending = $order->orderServices()
            ->where('status', OrderService::STATUS_RECOMMENDED)
            ->where('approval_batch', $order->approval_round)
            ->exists();
        if (! $hasPending) {
            throw new BusinessRuleException('Tidak ada rekomendasi yang menunggu klarifikasi.');
        }
        $message = trim($request->validated('message'));
        $entry = '['.now()->format('d/m/Y H:i').'] '.$message;
        $order->update([
            'customer_notes' => filled($order->customer_notes) ? $order->customer_notes."\n\n".$entry : $entry,
        ]);
        $this->logger->log('customer.clarification_requested', 'Pelanggan meminta klarifikasi untuk '.$order->order_number.'.', $order, ['message' => $message]);
        $this->notifications->send(
            $request->user()->customer,
            'clarification_submitted',
            'Pertanyaan Anda telah dikirim',
            'Tim Calseus Lab akan meninjau pertanyaan Anda untuk pesanan '.$order->order_number.'.',
            route('portal.orders.show', $order),
        );

        return back()->with('success', 'Pertanyaan terkirim. Tim Calseus Lab akan meninjaunya sebelum Anda memberi keputusan.');
    }

    private function ownedOrder(User $user, int $orderId): Order
    {
        return Order::query()
            ->where('customer_id', $user->customer_id)
            ->whereKey($orderId)
            ->firstOrFail();
    }

    /** @return list<array{label: string, done: bool, current: bool, at: mixed}> */
    private function timeline(Order $order): array
    {
        $stages = [
            ['new', 'Pesanan diterima', $order->created_at],
            ['inspection', 'Pemeriksaan sepatu', null],
            ['waiting_approval', 'Menunggu persetujuan', $order->status === Order::STATUS_WAITING_APPROVAL ? $order->updated_at : null],
            ['in_progress', 'Treatment berlangsung', $order->started_at],
            ['quality_control', 'Quality check', $order->submitted_to_qc_at],
            ['ready_for_pickup', 'Siap diserahkan', $order->ready_at],
            ['completed', 'Selesai', $order->completed_at],
        ];
        $currentIndex = match ($order->status) {
            Order::STATUS_NEW => 0,
            Order::STATUS_INSPECTION => 1,
            Order::STATUS_WAITING_APPROVAL => 2,
            Order::STATUS_APPROVED, Order::STATUS_IN_PROGRESS => 3,
            Order::STATUS_QUALITY_CONTROL => 4,
            Order::STATUS_READY_FOR_PICKUP => 5,
            Order::STATUS_COMPLETED => 6,
            default => -1,
        };

        return collect($stages)->map(fn (array $stage, int $index) => [
            'label' => $stage[1],
            'at' => $stage[2] ?: ($index === 0 ? $order->created_at : null),
            'done' => $order->status === Order::STATUS_COMPLETED || $index < $currentIndex,
            'current' => $index === $currentIndex,
        ])->all();
    }
}

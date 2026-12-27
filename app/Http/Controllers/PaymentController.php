<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Services\FinancialReportService;
use App\Services\PaymentService;
use App\Services\SecureFileStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly FinancialReportService $financial,
        private readonly PaymentService $payments,
        private readonly SecureFileStore $files,
    ) {}

    public function index(Request $request): View
    {
        $query = Payment::query()->with(['order.customer', 'recorder']);

        if ($type = $request->query('type')) {
            if (in_array($type, [Payment::TYPE_PAYMENT, Payment::TYPE_REFUND], true)) {
                $query->where('type', $type);
            }
        }
        if ($method = $request->query('method')) {
            if (array_key_exists($method, Payment::METHODS)) {
                $query->where('method', $method);
            }
        }
        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'like', '%'.$search.'%')
                    ->orWhere('reference_number', 'like', '%'.$search.'%')
                    ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', '%'.$search.'%'));
            });
        }

        $now = now();

        return view('finance.payments.index', [
            'payments' => $query->orderByDesc('paid_at')->orderByDesc('id')->paginate(15)->withQueryString(),
            'summary' => [
                'month_in' => (float) Payment::query()->where('type', Payment::TYPE_PAYMENT)->whereBetween('paid_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])->sum('amount'),
                'month_refund' => (float) Payment::query()->where('type', Payment::TYPE_REFUND)->whereBetween('paid_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])->sum('amount'),
                'total_in' => (float) Payment::query()->where('type', Payment::TYPE_PAYMENT)->sum('amount'),
                'total_refund' => (float) Payment::query()->where('type', Payment::TYPE_REFUND)->sum('amount'),
            ],
            'filters' => [
                'type' => $request->query('type', ''),
                'method' => $request->query('method', ''),
                'q' => $search ?? '',
            ],
        ]);
    }

    public function store(PaymentRequest $request, Order $order): RedirectResponse
    {
        $this->payments->record($order, $request->validated(), $request->user(), $request->file('proof'));

        return redirect()->route('orders.show', $order)->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function refund(PaymentRequest $request, Order $order): RedirectResponse
    {
        $this->payments->refund($order, $request->validated(), $request->user(), $request->file('proof'));

        return redirect()->route('orders.show', $order)->with('success', 'Pengembalian dana berhasil dicatat.');
    }

    public function proof(Payment $payment, Request $request): StreamedResponse
    {
        abort_unless($request->user()->hasAnyRole(['owner', 'finance']), 403);
        abort_unless(filled($payment->proof_path) && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path, basename($payment->proof_path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

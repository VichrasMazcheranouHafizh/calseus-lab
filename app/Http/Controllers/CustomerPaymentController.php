<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\CustomerPaymentSubmissionRequest;
use App\Models\CustomerPaymentSubmission;
use App\Models\Order;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\CustomerNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerPaymentController extends Controller
{
    public function __construct(
        private readonly CustomerNotificationService $notifications,
        private readonly ActivityLogger $logger,
    ) {}

    public function show(Request $request, Order $order): View
    {
        $order = $this->ownedOrder($request->user(), $order->id);
        $order->load(['payments', 'paymentSubmissions' => fn ($query) => $query->latest()]);

        return view('portal.orders.payment', [
            'order' => $order,
            'instructions' => setting('payment_instructions', 'Hubungi Calseus Lab untuk instruksi pembayaran yang berlaku.'),
        ]);
    }

    public function store(CustomerPaymentSubmissionRequest $request, Order $order): RedirectResponse
    {
        $order = $this->ownedOrder($request->user(), $order->id);
        $data = $request->validated();
        if (! $order->canRecordPayment()) {
            throw new BusinessRuleException('Pengajuan pembayaran tersedia setelah estimasi biaya disetujui.');
        }
        $path = null;
        try {
            $submission = DB::transaction(function () use ($request, $order, $data, &$path): CustomerPaymentSubmission {
                $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
                $pending = CustomerPaymentSubmission::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('status', CustomerPaymentSubmission::STATUS_PENDING)
                    ->sum('amount');
                if ((float) $data['amount'] > max(0, $lockedOrder->remainingBalance() - (float) $pending) + 0.009) {
                    throw new BusinessRuleException('Nominal melebihi sisa tagihan setelah memperhitungkan bukti yang sedang diverifikasi.');
                }
                $path = $request->file('proof')->store('customer-payment-proofs/'.$lockedOrder->order_number, 'local');

                return CustomerPaymentSubmission::query()->create([
                    'customer_id' => $request->user()->customer_id,
                    'order_id' => $lockedOrder->id,
                    'amount' => round((float) $data['amount'], 2),
                    'method' => $data['method'],
                    'reference_number' => filled($data['reference_number'] ?? null) ? trim($data['reference_number']) : null,
                    'proof_path' => $path,
                    'status' => CustomerPaymentSubmission::STATUS_PENDING,
                ]);
            });
        } catch (\Throwable $exception) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
        $this->logger->log('customer.payment_submitted', 'Bukti pembayaran untuk '.$order->order_number.' menunggu verifikasi.', $submission);
        $this->notifications->send($request->user()->customer, 'payment_submitted', 'Bukti pembayaran diterima', 'Bukti pembayaran menunggu verifikasi tim Calseus Lab.', route('portal.orders.payment', $order));

        return back()->with('success', 'Bukti pembayaran terkirim dan menunggu verifikasi. Saldo belum berubah sampai diverifikasi.');
    }

    private function ownedOrder(User $user, int $id): Order
    {
        return Order::query()->where('customer_id', $user->customer_id)->whereKey($id)->firstOrFail();
    }
}

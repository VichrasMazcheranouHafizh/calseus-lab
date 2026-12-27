<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\CustomerPaymentSubmission;
use App\Services\ActivityLogger;
use App\Services\CustomerNotificationService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentSubmissionAdminController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly CustomerNotificationService $notifications,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(): View
    {
        return view('finance.payment-submissions.index', [
            'submissions' => CustomerPaymentSubmission::query()
                ->with(['customer', 'order', 'reviewer'])
                ->latest()
                ->paginate(20),
        ]);
    }

    public function proof(CustomerPaymentSubmission $submission): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($submission->proof_path), 404);

        return Storage::disk('local')->response($submission->proof_path, basename($submission->proof_path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function verify(Request $request, CustomerPaymentSubmission $submission): RedirectResponse
    {
        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:1000']]);
        $payment = DB::transaction(function () use ($request, $submission, $data) {
            $locked = CustomerPaymentSubmission::query()->lockForUpdate()->with('order')->findOrFail($submission->id);
            if ($locked->status !== CustomerPaymentSubmission::STATUS_PENDING) {
                throw new BusinessRuleException('Bukti pembayaran sudah pernah diproses.');
            }
            $payment = $this->payments->record($locked->order, [
                'amount' => $locked->amount,
                'method' => $locked->method,
                'paid_at' => now(),
                'reference_number' => $locked->reference_number,
                'notes' => 'Diverifikasi dari pengajuan pelanggan #'.$locked->id,
            ], $request->user());
            $payment->update(['proof_path' => $locked->proof_path]);
            $locked->update([
                'payment_id' => $payment->id,
                'status' => CustomerPaymentSubmission::STATUS_VERIFIED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => filled($data['review_notes'] ?? null) ? trim((string) $data['review_notes']) : null,
            ]);

            return $payment;
        });
        $submission->refresh();
        $order = $payment->order()->firstOrFail();
        $this->logger->log('customer.payment_verified', 'Bukti pembayaran diverifikasi dan pembayaran '.$payment->payment_number.' dicatat.', $submission, ['payment_id' => $payment->id]);
        $this->notifications->send($submission->customer, 'payment_verified', 'Pembayaran diverifikasi', 'Pembayaran '.$payment->payment_number.' telah dicatat pada pesanan '.$order->order_number.'.', route('portal.orders.payment', $order));

        return back()->with('success', 'Pembayaran diverifikasi dan dicatat ke ledger.');
    }

    public function reject(Request $request, CustomerPaymentSubmission $submission): RedirectResponse
    {
        $data = $request->validate(['review_notes' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($request, $submission, $data) {
            $locked = CustomerPaymentSubmission::query()->lockForUpdate()->findOrFail($submission->id);
            if ($locked->status !== CustomerPaymentSubmission::STATUS_PENDING) {
                throw new BusinessRuleException('Bukti pembayaran sudah pernah diproses.');
            }
            $locked->update([
                'status' => CustomerPaymentSubmission::STATUS_REJECTED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => trim($data['review_notes']),
            ]);
        });
        $submission->refresh();
        $this->logger->log('customer.payment_rejected', 'Bukti pembayaran ditolak untuk '.$submission->order->order_number.'.', $submission);
        $this->notifications->send($submission->customer, 'payment_rejected', 'Bukti pembayaran perlu diperbaiki', 'Bukti pembayaran untuk '.$submission->order->order_number.' belum dapat diverifikasi: '.$submission->review_notes, route('portal.orders.payment', $submission->order));

        return back()->with('success', 'Pengajuan ditolak dengan catatan untuk pelanggan.');
    }
}

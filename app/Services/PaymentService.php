<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        private readonly NumberGenerator $numbers,
        private readonly SecureFileStore $files,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(Order $order, array $data, User $user, ?UploadedFile $proof = null): Payment
    {
        return DB::transaction(function () use ($order, $data, $user, $proof) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->canRecordPayment()) {
                throw new BusinessRuleException('Pembayaran hanya dapat dicatat setelah pesanan disetujui dan sebelum dibatalkan.');
            }

            $amount = round((float) ($data['amount'] ?? 0), 2);
            if ($amount <= 0) {
                throw new BusinessRuleException('Nominal pembayaran harus lebih dari nol.');
            }
            $remaining = $order->remainingBalance();
            if ($amount > $remaining + 0.009) {
                throw new BusinessRuleException('Nominal melebihi sisa tagihan '.rupiah($remaining).'.');
            }
            if (! in_array($data['method'] ?? '', array_keys(Payment::METHODS), true)) {
                throw new BusinessRuleException('Metode pembayaran tidak valid.');
            }

            $proofPath = null;
            if ($proof) {
                $meta = $this->files->storeDocument($proof, 'finance/payment-proofs', 'proof', 4_194_304);
                $proofPath = $meta['path'];
            }

            $payment = Payment::query()->create([
                'payment_number' => $this->numbers->paymentNumber(),
                'order_id' => $order->id,
                'type' => Payment::TYPE_PAYMENT,
                'amount' => $amount,
                'method' => $data['method'],
                'paid_at' => Carbon::parse($data['paid_at']),
                'reference_number' => filled($data['reference_number'] ?? null) ? trim((string) $data['reference_number']) : null,
                'proof_path' => $proofPath,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                'recorded_by' => $user->id,
            ]);

            $this->logger->log(
                'payment.recorded',
                'Pembayaran '.rupiah($amount).' ('.$payment->methodLabel().') dicatat untuk '.$order->order_number.'.',
                $order,
                ['payment_id' => $payment->id, 'payment_number' => $payment->payment_number]
            );

            return $payment;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function refund(Order $order, array $data, User $user, ?UploadedFile $proof = null): Payment
    {
        return DB::transaction(function () use ($order, $data, $user, $proof) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->isCancelled()) {
                throw new BusinessRuleException('Pengembalian dana hanya dapat dicatat untuk pesanan yang dibatalkan.');
            }

            $amount = round((float) ($data['amount'] ?? 0), 2);
            if ($amount <= 0) {
                throw new BusinessRuleException('Nominal pengembalian dana harus lebih dari nol.');
            }
            $paid = $order->netPaid();
            if ($amount > $paid + 0.009) {
                throw new BusinessRuleException('Nominal pengembalian dana melebihi dana yang telah diterima ('.rupiah($paid).').');
            }
            if (! in_array($data['method'] ?? '', array_keys(Payment::METHODS), true)) {
                throw new BusinessRuleException('Metode pengembalian dana tidak valid.');
            }

            $proofPath = null;
            if ($proof) {
                $meta = $this->files->storeDocument($proof, 'finance/refund-proofs', 'refund', 4_194_304);
                $proofPath = $meta['path'];
            }

            $refund = Payment::query()->create([
                'payment_number' => $this->numbers->paymentNumber(),
                'order_id' => $order->id,
                'type' => Payment::TYPE_REFUND,
                'amount' => $amount,
                'method' => $data['method'],
                'paid_at' => Carbon::parse($data['paid_at']),
                'reference_number' => filled($data['reference_number'] ?? null) ? trim((string) $data['reference_number']) : null,
                'proof_path' => $proofPath,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                'recorded_by' => $user->id,
            ]);

            $this->logger->log(
                'payment.refunded',
                'Pengembalian dana '.rupiah($amount).' dicatat untuk '.$order->order_number.'.',
                $order,
                ['payment_id' => $refund->id, 'payment_number' => $refund->payment_number]
            );

            return $refund;
        });
    }
}

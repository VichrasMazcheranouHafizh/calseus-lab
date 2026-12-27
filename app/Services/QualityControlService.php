<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\CarePassport;
use App\Models\Order;
use App\Models\OrderService;
use App\Models\QualityCheck;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class QualityControlService
{
    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly CustomerNotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(CarePassport $passport, array $data, User $user): QualityCheck
    {
        return DB::transaction(function () use ($passport, $data, $user) {
            $passport = CarePassport::query()->lockForUpdate()->findOrFail($passport->id);
            $passport->loadMissing('shoe');
            $order = Order::query()->lockForUpdate()->findOrFail($passport->shoe->order_id);

            if ($order->status !== Order::STATUS_QUALITY_CONTROL) {
                throw new BusinessRuleException('QC hanya dapat dicatat saat pesanan berada pada tahap Quality Control.');
            }

            $hasIncluded = OrderService::query()
                ->where('order_shoe_id', $passport->order_shoe_id)
                ->whereIn('status', OrderService::INCLUDED_STATUSES)
                ->exists();
            if (! $hasIncluded) {
                throw new BusinessRuleException('Sepatu ini tidak memiliki layanan yang disetujui untuk diperiksa.');
            }

            $checks = [];
            foreach (array_keys(QualityCheck::CHECK_FIELDS) as $field) {
                $checks[$field] = (bool) ($data[$field] ?? false);
            }
            $passed = ! in_array(false, $checks, true);
            $notes = filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null;

            if (! $passed && $notes === null) {
                throw new BusinessRuleException('Catatan QC wajib diisi apabila ada butir pemeriksaan yang belum lulus.');
            }

            $check = QualityCheck::query()->create(array_merge($checks, [
                'care_passport_id' => $passport->id,
                'order_shoe_id' => $passport->order_shoe_id,
                'checked_by' => $user->id,
                'notes' => $notes,
                'passed' => $passed,
                'checked_at' => now(),
            ]));

            $passport->update(['qc_status' => $passed ? CarePassport::QC_PASSED : CarePassport::QC_FAILED]);

            $this->logger->log(
                'quality_check.recorded',
                'QC '.$passport->passport_number.' '.($passed ? 'lulus' : 'belum lulus').'.',
                $order,
                ['quality_check_id' => $check->id, 'passed' => $passed]
            );

            if ($passed && $this->allRelevantPassed($order)) {
                $order->update([
                    'status' => Order::STATUS_READY_FOR_PICKUP,
                    'ready_at' => now(),
                ]);

                $this->logger->log(
                    'order.ready_for_pickup',
                    'Seluruh QC lulus. Pesanan '.$order->order_number.' siap diambil.',
                    $order
                );
                $remaining = $order->remainingBalance();
                $this->notifications->sendToCustomerId(
                    (int) $order->customer_id,
                    'order_ready',
                    'Pesanan siap diambil',
                    'Pesanan '.$order->order_number.' telah lulus quality control.'
                        .($remaining > 0.009 ? ' Sisa pembayaran '.rupiah($remaining).'.' : ''),
                    route('portal.orders.show', $order),
                );
            }

            return $check;
        });
    }

    public function allRelevantPassed(Order $order): bool
    {
        $order->loadMissing('shoes.passport', 'shoes.orderServices');
        $relevant = $order->shoes->filter(
            fn ($shoe) => $shoe->orderServices->whereIn('status', OrderService::INCLUDED_STATUSES)->isNotEmpty()
        );

        if ($relevant->isEmpty()) {
            return false;
        }

        return $relevant->every(
            fn ($shoe) => $shoe->passport && $shoe->passport->qc_status === CarePassport::QC_PASSED
        );
    }
}

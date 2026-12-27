<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\CarePassport;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderService;
use App\Models\OrderShoe;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderWorkflowService
{
    public function __construct(
        private readonly NumberGenerator $numbers,
        private readonly PassportService $passports,
        private readonly TreatmentService $treatments,
        private readonly WorkLogService $workLogs,
        private readonly ActivityLogger $logger,
        private readonly CustomerNotificationService $notifications,
    ) {}

    /**
     * @param  array{customer_id: int, estimated_completion_date?: string|null, customer_notes?: string|null, internal_notes?: string|null, shoes: array<int, array<string, mixed>>}  $data
     */
    public function createOrder(array $data, User $user): Order
    {
        return DB::transaction(function () use ($data, $user) {
            $customer = Customer::query()->findOrFail($data['customer_id']);
            if ($customer->is_archived) {
                throw new BusinessRuleException('Pelanggan yang diarsipkan tidak dapat dibuatkan pesanan baru.');
            }

            $order = Order::query()->create([
                'order_number' => $this->numbers->orderNumber(),
                'customer_id' => $customer->id,
                'status' => Order::STATUS_NEW,
                'estimated_completion_date' => $data['estimated_completion_date'] ?? null,
                'customer_notes' => $data['customer_notes'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'created_by' => $user->id,
            ]);

            foreach (array_values($data['shoes']) as $index => $shoeData) {
                $shoe = OrderShoe::query()->create([
                    'order_id' => $order->id,
                    'shoe_number' => $index + 1,
                    'shoe_type' => trim((string) $shoeData['shoe_type']),
                    'brand' => filled($shoeData['brand'] ?? null) ? trim((string) $shoeData['brand']) : null,
                    'material' => filled($shoeData['material'] ?? null) ? trim((string) $shoeData['material']) : null,
                    'color' => filled($shoeData['color'] ?? null) ? trim((string) $shoeData['color']) : null,
                    'size' => filled($shoeData['size'] ?? null) ? trim((string) $shoeData['size']) : null,
                ]);

                $this->passports->createForShoe($shoe, $user);
            }

            $this->logger->log(
                'order.created',
                'Pesanan '.$order->order_number.' dibuat untuk '.$customer->customer_code.'.',
                $order,
                ['shoes' => count($data['shoes'])]
            );

            return $order->fresh(['shoes.passport']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addShoe(Order $order, array $data, User $user): OrderShoe
    {
        return DB::transaction(function () use ($order, $data, $user) {
            $order = $this->lockOrder($order);
            if (! in_array($order->status, [Order::STATUS_NEW, Order::STATUS_INSPECTION], true)) {
                throw new BusinessRuleException('Sepatu hanya dapat ditambahkan sebelum pengajuan persetujuan.');
            }

            $nextNumber = ((int) $order->shoes()->max('shoe_number')) + 1;
            $shoe = OrderShoe::query()->create([
                'order_id' => $order->id,
                'shoe_number' => $nextNumber,
                'shoe_type' => trim((string) $data['shoe_type']),
                'brand' => filled($data['brand'] ?? null) ? trim((string) $data['brand']) : null,
                'material' => filled($data['material'] ?? null) ? trim((string) $data['material']) : null,
                'color' => filled($data['color'] ?? null) ? trim((string) $data['color']) : null,
                'size' => filled($data['size'] ?? null) ? trim((string) $data['size']) : null,
            ]);

            $this->passports->createForShoe($shoe, $user);

            $this->logger->log(
                'order.shoe_added',
                'Sepatu #'.$nextNumber.' ditambahkan ke pesanan '.$order->order_number.'.',
                $order
            );

            return $shoe;
        });
    }

    /**
     * @param  array{service_id: int, price: float|string, recommendation_reason?: string|null}  $data
     */
    public function addRecommendation(OrderShoe $shoe, array $data, User $user): OrderService
    {
        return DB::transaction(function () use ($shoe, $data, $user) {
            $order = $this->lockOrder($shoe->order);
            if (! in_array($order->status, [Order::STATUS_NEW, Order::STATUS_INSPECTION], true)) {
                throw new BusinessRuleException('Rekomendasi awal hanya dapat diubah sebelum pengajuan persetujuan.');
            }

            $service = Service::query()->where('is_active', true)->find($data['service_id'] ?? null);
            if (! $service) {
                throw new BusinessRuleException('Layanan tidak ditemukan atau sedang nonaktif.');
            }

            $price = $this->assertPriceWithinRange($service, (float) ($data['price'] ?? 0));

            $orderService = OrderService::query()->create([
                'order_id' => $order->id,
                'order_shoe_id' => $shoe->id,
                'service_id' => $service->id,
                'service_code' => $service->code,
                'service_name' => $service->name,
                'service_category' => $service->category,
                'price' => $price,
                'status' => OrderService::STATUS_RECOMMENDED,
                'is_additional' => false,
                'approval_batch' => $order->approval_round,
                'recommended_at' => now(),
                'recommended_by' => $user->id,
                'recommendation_reason' => filled($data['recommendation_reason'] ?? null) ? trim((string) $data['recommendation_reason']) : null,
            ]);

            if ($order->status === Order::STATUS_NEW) {
                $order->update(['status' => Order::STATUS_INSPECTION]);
            }
            $this->refreshTotals($order);

            $this->logger->log(
                'order.recommendation_added',
                'Rekomendasi '.$service->name.' ('.rupiah($price).') ditambahkan pada '.$order->order_number.'.',
                $order,
                ['order_service_id' => $orderService->id]
            );

            return $orderService;
        });
    }

    public function removeRecommendation(OrderService $orderService, User $user): void
    {
        DB::transaction(function () use ($orderService) {
            $order = $this->lockOrder($orderService->order);
            $orderService = OrderService::query()->lockForUpdate()->findOrFail($orderService->id);

            if (! in_array($order->status, [Order::STATUS_NEW, Order::STATUS_INSPECTION], true)) {
                throw new BusinessRuleException('Rekomendasi tidak dapat dihapus setelah diajukan untuk persetujuan.');
            }
            if ($orderService->is_additional || $orderService->status !== OrderService::STATUS_RECOMMENDED) {
                throw new BusinessRuleException('Hanya rekomendasi awal yang belum diputuskan yang dapat dihapus.');
            }

            $name = $orderService->service_name;
            $orderService->delete();
            $this->refreshTotals($order);

            $this->logger->log(
                'order.recommendation_removed',
                'Rekomendasi '.$name.' dihapus dari '.$order->order_number.'.',
                $order
            );
        });
    }

    public function submitForApproval(Order $order, User $user): Order
    {
        return DB::transaction(function () use ($order) {
            $order = $this->lockOrder($order);
            if (! in_array($order->status, [Order::STATUS_INSPECTION, Order::STATUS_NEW], true)) {
                throw new BusinessRuleException('Pesanan hanya dapat diajukan untuk persetujuan dari tahap inspeksi.');
            }

            $order->load(['shoes.inspection', 'shoes.passport', 'shoes.orderServices']);
            if ($order->shoes->isEmpty()) {
                throw new BusinessRuleException('Pesanan belum memiliki sepatu.');
            }

            foreach ($order->shoes as $shoe) {
                if (! $shoe->inspection) {
                    throw new BusinessRuleException('Lengkapi inspeksi untuk '.$shoe->label().' terlebih dahulu.');
                }
                if (! $shoe->passport || ! $shoe->passport->beforePhotos()->exists()) {
                    throw new BusinessRuleException('Unggah minimal satu foto before untuk '.$shoe->label().'.');
                }
                $hasRecommendation = $shoe->orderServices->contains(fn (OrderService $s) => $s->status === OrderService::STATUS_RECOMMENDED);
                if (! $hasRecommendation) {
                    throw new BusinessRuleException('Tambahkan minimal satu rekomendasi layanan untuk '.$shoe->label().'.');
                }
            }

            $order->update([
                'status' => Order::STATUS_WAITING_APPROVAL,
                'status_before_approval' => null,
            ]);
            $this->refreshTotals($order);

            $this->logger->log(
                'order.submitted_for_approval',
                'Pesanan '.$order->order_number.' diajukan untuk persetujuan pelanggan.',
                $order
            );
            $this->notifyOrder(
                $order,
                'approval_requested',
                'Rekomendasi layanan siap ditinjau',
                'Pesanan '.$order->order_number.' menunggu keputusan Anda.',
            );

            return $order->fresh();
        });
    }

    /**
     * @param  array<int, string>  $decisions  order_service_id => approved|rejected
     */
    public function approve(Order $order, array $decisions, string $approverName, ?string $notes, User $user): Order
    {
        return DB::transaction(function () use ($order, $decisions, $approverName, $notes, $user) {
            $order = $this->lockOrder($order);
            if ($order->status !== Order::STATUS_WAITING_APPROVAL) {
                throw new BusinessRuleException('Pesanan tidak sedang menunggu persetujuan.');
            }

            $pending = OrderService::query()
                ->where('order_id', $order->id)
                ->where('status', OrderService::STATUS_RECOMMENDED)
                ->where('approval_batch', $order->approval_round)
                ->lockForUpdate()
                ->get();

            if ($pending->isEmpty()) {
                throw new BusinessRuleException('Tidak ada rekomendasi yang menunggu keputusan.');
            }

            $approvedIds = [];
            foreach ($pending as $item) {
                $decision = $decisions[$item->id] ?? null;
                if (! in_array($decision, ['approved', 'rejected'], true)) {
                    throw new BusinessRuleException('Setiap rekomendasi harus diputuskan: setujui atau tolak.');
                }
                if ($decision === 'approved') {
                    $approvedIds[] = $item->id;
                }
            }

            if ($approvedIds === []) {
                throw new BusinessRuleException('Minimal satu layanan harus disetujui. Jika seluruh layanan ditolak, batalkan pesanan dengan alasan yang jelas.');
            }

            foreach ($pending as $item) {
                $approved = in_array($item->id, $approvedIds, true);
                $item->update($approved ? [
                    'status' => OrderService::STATUS_APPROVED,
                    'approved_at' => now(),
                    'price_locked_at' => now(),
                    'approved_by' => $user->id,
                ] : [
                    'status' => OrderService::STATUS_REJECTED,
                    'approved_at' => null,
                    'price_locked_at' => null,
                    'approved_by' => $user->id,
                ]);
            }

            $isAdditionalRound = $order->status_before_approval !== null;
            if ($isAdditionalRound) {
                $resume = $order->status_before_approval ?: Order::STATUS_APPROVED;
                if (! in_array($resume, [Order::STATUS_APPROVED, Order::STATUS_IN_PROGRESS], true)) {
                    $resume = Order::STATUS_IN_PROGRESS;
                }
                $order->status = $resume;
                $order->status_before_approval = null;
                if ($resume === Order::STATUS_IN_PROGRESS) {
                    $this->treatments->initializeForOrder($order);
                    $shoeIds = OrderService::query()->whereIn('id', $approvedIds)->pluck('order_shoe_id')->unique();
                    CarePassport::query()->whereIn('order_shoe_id', $shoeIds)->update(['qc_status' => CarePassport::QC_PENDING]);
                }
            } else {
                $order->status = Order::STATUS_APPROVED;
                $order->approved_at = now();
            }

            $order->approved_by_name = trim($approverName);
            $order->approval_notes = filled($notes) ? trim((string) $notes) : null;
            $order->save();

            $this->refreshTotals($order);

            $this->logger->log(
                'order.approved',
                'Persetujuan pelanggan dicatat untuk '.$order->order_number.' ('.count($approvedIds).' layanan disetujui, '.($pending->count() - count($approvedIds)).' ditolak).',
                $order,
                ['approved_ids' => $approvedIds, 'round' => $order->approval_round]
            );
            $this->notifyOrder(
                $order,
                'approval_recorded',
                'Keputusan rekomendasi tersimpan',
                'Keputusan Anda untuk pesanan '.$order->order_number.' telah dicatat.',
            );

            return $order->fresh();
        });
    }

    /**
     * @param  array{service_id: int, price: float|string, recommendation_reason: string}  $data
     */
    public function addAdditionalService(Order $order, OrderShoe $shoe, array $data, User $user): OrderService
    {
        return DB::transaction(function () use ($order, $shoe, $data, $user) {
            $order = $this->lockOrder($order);
            if (! in_array($order->status, [Order::STATUS_APPROVED, Order::STATUS_IN_PROGRESS, Order::STATUS_QUALITY_CONTROL, Order::STATUS_READY_FOR_PICKUP], true)) {
                throw new BusinessRuleException('Layanan tambahan hanya dapat diajukan setelah pesanan disetujui dan belum selesai.');
            }
            if ($shoe->order_id !== $order->id) {
                throw new BusinessRuleException('Sepatu tidak termasuk dalam pesanan ini.');
            }

            $service = Service::query()->where('is_active', true)->find($data['service_id'] ?? null);
            if (! $service) {
                throw new BusinessRuleException('Layanan tidak ditemukan atau sedang nonaktif.');
            }

            $price = $this->assertPriceWithinRange($service, (float) ($data['price'] ?? 0));

            $previousStatus = $order->status;
            $newRound = $order->approval_round + 1;

            $orderService = OrderService::query()->create([
                'order_id' => $order->id,
                'order_shoe_id' => $shoe->id,
                'service_id' => $service->id,
                'service_code' => $service->code,
                'service_name' => $service->name,
                'service_category' => $service->category,
                'price' => $price,
                'status' => OrderService::STATUS_RECOMMENDED,
                'is_additional' => true,
                'approval_batch' => $newRound,
                'recommended_at' => now(),
                'recommended_by' => $user->id,
                'recommendation_reason' => trim((string) $data['recommendation_reason']),
            ]);

            $order->approval_round = $newRound;
            $order->status_before_approval = in_array($previousStatus, [Order::STATUS_QUALITY_CONTROL, Order::STATUS_READY_FOR_PICKUP], true)
                ? Order::STATUS_IN_PROGRESS
                : $previousStatus;
            $order->status = Order::STATUS_WAITING_APPROVAL;
            $order->save();

            $this->refreshTotals($order);

            $this->logger->log(
                'order.additional_service_requested',
                'Layanan tambahan '.$service->name.' ('.rupiah($price).') diajukan untuk persetujuan pada '.$order->order_number.'.',
                $order,
                ['order_service_id' => $orderService->id, 'previous_status' => $previousStatus]
            );
            $this->notifyOrder(
                $order,
                'additional_service_requested',
                'Layanan tambahan menunggu persetujuan',
                'Terdapat layanan tambahan '.$service->name.' untuk pesanan '.$order->order_number.' yang perlu Anda tinjau.',
            );

            return $orderService;
        });
    }

    public function startWork(Order $order, User $user): Order
    {
        return DB::transaction(function () use ($order) {
            $order = $this->lockOrder($order);
            if ($order->status !== Order::STATUS_APPROVED) {
                throw new BusinessRuleException('Pengerjaan hanya dapat dimulai setelah pesanan disetujui pelanggan.');
            }
            if ((float) $order->approved_total <= 0) {
                throw new BusinessRuleException('Pesanan belum memiliki layanan yang disetujui.');
            }

            $order->update([
                'status' => Order::STATUS_IN_PROGRESS,
                'started_at' => $order->started_at ?? now(),
            ]);

            $this->treatments->initializeForOrder($order);

            $this->logger->log(
                'order.work_started',
                'Pengerjaan pesanan '.$order->order_number.' dimulai.',
                $order
            );
            $this->notifyOrder(
                $order,
                'work_started',
                'Pengerjaan dimulai',
                'Sepatu Anda untuk pesanan '.$order->order_number.' sedang dikerjakan.',
            );

            return $order->fresh();
        });
    }

    public function submitToQc(Order $order, User $user): Order
    {
        return DB::transaction(function () use ($order) {
            $order = $this->lockOrder($order);
            if ($order->status !== Order::STATUS_IN_PROGRESS) {
                throw new BusinessRuleException('Pesanan hanya dapat diajukan ke QC saat sedang dikerjakan.');
            }

            $order->load(['shoes.passport', 'orderServices.treatmentRecord']);
            $included = $order->orderServices->whereIn('status', OrderService::INCLUDED_STATUSES);
            if ($included->isEmpty()) {
                throw new BusinessRuleException('Tidak ada layanan yang disetujui untuk diperiksa.');
            }

            $incomplete = $included->filter(fn (OrderService $s) => ! $s->treatmentRecord || ! $s->treatmentRecord->isCompleted());
            if ($incomplete->isNotEmpty()) {
                throw new BusinessRuleException('Selesaikan seluruh layanan terlebih dahulu: '.$incomplete->pluck('service_name')->unique()->implode(', ').'.');
            }

            foreach ($order->shoes as $shoe) {
                $hasIncluded = $included->where('order_shoe_id', $shoe->id)->isNotEmpty();
                if (! $hasIncluded) {
                    continue;
                }
                if (! $shoe->passport) {
                    throw new BusinessRuleException('Care Passport untuk '.$shoe->label().' belum tersedia.');
                }
                if (! $shoe->passport->isAfterDocumented()) {
                    throw new BusinessRuleException('Lengkapi dokumentasi after (catatan hasil, aftercare, dan foto after) untuk '.$shoe->label().'.');
                }
            }

            $order->update([
                'status' => Order::STATUS_QUALITY_CONTROL,
                'submitted_to_qc_at' => now(),
            ]);

            $this->logger->log(
                'order.submitted_to_qc',
                'Pesanan '.$order->order_number.' diajukan ke Quality Control.',
                $order
            );
            $this->notifyOrder(
                $order,
                'quality_control_started',
                'Pesanan memasuki quality control',
                'Hasil pengerjaan pesanan '.$order->order_number.' sedang diperiksa akhir.',
            );

            return $order->fresh();
        });
    }

    public function rework(Order $order, User $user): Order
    {
        return DB::transaction(function () use ($order) {
            $order = $this->lockOrder($order);
            if ($order->status !== Order::STATUS_QUALITY_CONTROL) {
                throw new BusinessRuleException('Pengerjaan ulang hanya dapat dimulai dari tahap Quality Control.');
            }
            $failed = CarePassport::query()
                ->whereHas('shoe', fn ($q) => $q->where('order_id', $order->id))
                ->where('qc_status', CarePassport::QC_FAILED)
                ->exists();
            if (! $failed) {
                throw new BusinessRuleException('Belum ada hasil QC yang gagal. Selesaikan pemeriksaan QC terlebih dahulu.');
            }

            $order->update(['status' => Order::STATUS_IN_PROGRESS, 'submitted_to_qc_at' => null]);

            $this->logger->log(
                'order.rework_started',
                'Pesanan '.$order->order_number.' dikembalikan ke pengerjaan untuk perbaikan hasil QC.',
                $order
            );

            return $order->fresh();
        });
    }

    public function complete(Order $order, User $user): Order
    {
        return DB::transaction(function () use ($order, $user) {
            $order = $this->lockOrder($order);
            if ($order->status !== Order::STATUS_READY_FOR_PICKUP) {
                throw new BusinessRuleException('Pesanan hanya dapat diselesaikan setelah seluruh QC lulus dan status Siap Diambil.');
            }
            if ($order->remainingBalance() > 0.009) {
                throw new BusinessRuleException('Pesanan belum dapat diselesaikan karena masih ada sisa pembayaran '.rupiah($order->remainingBalance()).'.');
            }

            $order->update([
                'status' => Order::STATUS_COMPLETED,
                'completed_at' => now(),
                'completed_by' => $user->id,
            ]);

            $this->logger->log(
                'order.completed',
                'Pesanan '.$order->order_number.' diselesaikan dan diserahkan kepada pelanggan.',
                $order
            );
            $this->notifyOrder(
                $order,
                'order_completed',
                'Pesanan selesai',
                'Pesanan '.$order->order_number.' telah selesai. Terima kasih telah merawat sepatu Anda bersama Calseus Lab.',
            );

            return $order->fresh();
        });
    }

    public function cancel(Order $order, string $reason, User $user): Order
    {
        return DB::transaction(function () use ($order, $reason) {
            $order = $this->lockOrder($order);
            if (! $order->canBeCancelled()) {
                throw new BusinessRuleException('Pesanan dengan status ini tidak dapat dibatalkan.');
            }

            $reason = trim($reason);
            if ($reason === '') {
                throw new BusinessRuleException('Alasan pembatalan wajib diisi.');
            }

            $this->workLogs->closeRunningForOrder($order);

            OrderService::query()
                ->where('order_id', $order->id)
                ->where('status', OrderService::STATUS_RECOMMENDED)
                ->update(['status' => OrderService::STATUS_CANCELLED]);

            $order->update([
                'status' => Order::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
                'status_before_approval' => null,
            ]);
            $this->refreshTotals($order);

            $this->logger->log(
                'order.cancelled',
                'Pesanan '.$order->order_number.' dibatalkan: '.$reason,
                $order
            );
            $this->notifyOrder(
                $order,
                'order_cancelled',
                'Pesanan dibatalkan',
                'Pesanan '.$order->order_number.' dibatalkan. Alasan: '.$reason,
            );

            return $order->fresh();
        });
    }

    public function updateSchedule(Order $order, ?string $estimatedDate, ?string $customerNotes, ?string $internalNotes, User $user): Order
    {
        return DB::transaction(function () use ($order, $estimatedDate, $customerNotes, $internalNotes) {
            $order = $this->lockOrder($order);
            if (in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true)) {
                throw new BusinessRuleException('Pesanan yang sudah selesai atau dibatalkan tidak dapat diubah jadwalnya.');
            }

            $order->update([
                'estimated_completion_date' => $estimatedDate ?: null,
                'customer_notes' => filled($customerNotes) ? trim($customerNotes) : null,
                'internal_notes' => filled($internalNotes) ? trim($internalNotes) : null,
            ]);

            $this->logger->log(
                'order.schedule_updated',
                'Jadwal/catatan pesanan '.$order->order_number.' diperbarui.',
                $order
            );

            return $order->fresh();
        });
    }

    public function refreshTotals(Order $order): void
    {
        $services = OrderService::query()->where('order_id', $order->id)->get();
        $proposed = (float) $services
            ->whereNotIn('status', [OrderService::STATUS_REJECTED, OrderService::STATUS_CANCELLED])
            ->sum(fn (OrderService $s) => (float) $s->price);
        $hasPending = $services->contains(fn (OrderService $s) => $s->status === OrderService::STATUS_RECOMMENDED);
        $included = $services->whereIn('status', OrderService::INCLUDED_STATUSES);
        $includedTotal = (float) $included->sum(fn (OrderService $s) => (float) $s->price);

        $approvedTotal = null;
        if (! $hasPending && $included->isNotEmpty()) {
            $approvedTotal = round($includedTotal, 2);
        } elseif ($order->approved_total !== null) {
            $approvedTotal = (float) $order->approved_total;
        }

        $order->forceFill([
            'subtotal' => round($proposed, 2),
            'approved_total' => $approvedTotal,
        ])->save();
    }

    private function lockOrder(Order $order): Order
    {
        return Order::query()->lockForUpdate()->findOrFail($order->id);
    }

    private function notifyOrder(Order $order, string $type, string $title, string $body): void
    {
        $this->notifications->sendToCustomerId(
            (int) $order->customer_id,
            $type,
            $title,
            $body,
            route('portal.orders.show', $order),
        );
    }

    private function assertPriceWithinRange(Service $service, float $price): float
    {
        $min = (float) $service->price_min;
        $max = (float) ($service->price_max ?? $service->price_min);
        if ($price < $min - 0.001 || $price > $max + 0.001) {
            throw new BusinessRuleException(
                'Harga '.$service->name.' harus berada dalam rentang '.rupiah($min).' – '.rupiah($max).'.'
            );
        }

        return round($price, 2);
    }
}

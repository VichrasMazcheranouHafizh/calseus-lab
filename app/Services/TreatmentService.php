<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\OrderService;
use App\Models\SopCompletion;
use App\Models\SopTemplate;
use App\Models\TreatmentRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TreatmentService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /**
     * Create treatment records (and snapshot SOP checklists) for all newly approved services.
     */
    public function initializeForOrder(Order $order): void
    {
        $services = OrderService::query()
            ->where('order_id', $order->id)
            ->where('status', OrderService::STATUS_APPROVED)
            ->get();

        foreach ($services as $orderService) {
            if (TreatmentRecord::query()->where('order_service_id', $orderService->id)->exists()) {
                continue;
            }

            $record = TreatmentRecord::query()->create([
                'order_service_id' => $orderService->id,
                'order_shoe_id' => $orderService->order_shoe_id,
                'status' => TreatmentRecord::STATUS_IN_PROGRESS,
                'duration_seconds' => 0,
            ]);

            $template = SopTemplate::query()
                ->where('service_id', $orderService->service_id)
                ->where('is_active', true)
                ->with('steps')
                ->first();

            if ($template) {
                foreach ($template->steps as $step) {
                    SopCompletion::query()->create([
                        'treatment_record_id' => $record->id,
                        'sop_step_id' => $step->id,
                        'step_title' => $step->title,
                        'is_required' => $step->is_required,
                        'is_checked' => false,
                    ]);
                }
            }
        }
    }

    /**
     * @param  array<int, int|string>  $checkedIds
     */
    public function syncChecklist(TreatmentRecord $record, array $checkedIds, User $user): TreatmentRecord
    {
        return DB::transaction(function () use ($record, $checkedIds, $user) {
            $record = TreatmentRecord::query()->lockForUpdate()->findOrFail($record->id);
            $order = Order::query()->lockForUpdate()->findOrFail($record->orderService->order_id);

            if ($order->status !== Order::STATUS_IN_PROGRESS) {
                throw new BusinessRuleException('Checklist SOP hanya dapat diubah saat pesanan sedang dikerjakan.');
            }
            if ($record->isCompleted()) {
                throw new BusinessRuleException('Checklist layanan yang sudah selesai tidak dapat diubah.');
            }

            $checked = array_map('intval', $checkedIds);
            foreach ($record->completions as $completion) {
                $isChecked = in_array($completion->id, $checked, true);
                if ($isChecked !== $completion->is_checked) {
                    $completion->update([
                        'is_checked' => $isChecked,
                        'checked_by' => $isChecked ? $user->id : null,
                        'checked_at' => $isChecked ? now() : null,
                    ]);
                }
            }

            $this->logger->log(
                'treatment.checklist_updated',
                'Checklist SOP untuk '.$record->orderService->service_name.' pada '.$order->order_number.' diperbarui.',
                $record
            );

            return $record->fresh(['completions', 'orderService', 'workLogs']);
        });
    }

    public function complete(TreatmentRecord $record, User $user): TreatmentRecord
    {
        return DB::transaction(function () use ($record, $user) {
            $record = TreatmentRecord::query()->lockForUpdate()->findOrFail($record->id);
            $order = Order::query()->lockForUpdate()->findOrFail($record->orderService->order_id);

            if ($order->status !== Order::STATUS_IN_PROGRESS) {
                throw new BusinessRuleException('Pengerjaan hanya dapat diselesaikan saat pesanan berstatus Dikerjakan.');
            }
            if ($record->isCompleted()) {
                throw new BusinessRuleException('Layanan ini sudah ditandai selesai.');
            }
            if ($record->runningLog()) {
                throw new BusinessRuleException('Hentikan timer waktu kerja terlebih dahulu sebelum menyelesaikan layanan.');
            }
            $record->load('completions', 'workLogs');
            if (! $record->requiredStepsComplete()) {
                throw new BusinessRuleException('Centang seluruh langkah SOP wajib sebelum menyelesaikan layanan.');
            }
            if (! $record->hasCompletedLog()) {
                throw new BusinessRuleException('Catat waktu kerja (timer atau log manual) sebelum menyelesaikan layanan.');
            }

            $record->update([
                'status' => TreatmentRecord::STATUS_COMPLETED,
                'operator_id' => $record->operator_id ?? $user->id,
                'finished_at' => now(),
                'duration_seconds' => (int) $record->workLogs->sum('duration_seconds'),
            ]);

            $this->logger->log(
                'treatment.completed',
                'Layanan '.$record->orderService->service_name.' pada '.$order->order_number.' selesai dikerjakan.',
                $record
            );

            return $record->fresh(['completions', 'orderService', 'workLogs']);
        });
    }

    public function reopen(TreatmentRecord $record, User $user): TreatmentRecord
    {
        return DB::transaction(function () use ($record) {
            $record = TreatmentRecord::query()->lockForUpdate()->findOrFail($record->id);
            $order = Order::query()->lockForUpdate()->findOrFail($record->orderService->order_id);

            if ($order->status !== Order::STATUS_IN_PROGRESS) {
                throw new BusinessRuleException('Layanan hanya dapat dibuka kembali saat pesanan berstatus Dikerjakan.');
            }
            if (! $record->isCompleted()) {
                throw new BusinessRuleException('Layanan ini masih dalam pengerjaan.');
            }

            $record->update([
                'status' => TreatmentRecord::STATUS_IN_PROGRESS,
                'finished_at' => null,
            ]);

            $this->logger->log(
                'treatment.reopened',
                'Layanan '.$record->orderService->service_name.' pada '.$order->order_number.' dibuka kembali untuk pengerjaan ulang.',
                $record
            );

            return $record->fresh(['completions', 'orderService', 'workLogs']);
        });
    }
}

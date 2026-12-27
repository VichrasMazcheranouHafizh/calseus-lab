<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\TreatmentRecord;
use App\Models\User;
use App\Models\WorkLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class WorkLogService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function start(TreatmentRecord $record, User $user): WorkLog
    {
        return DB::transaction(function () use ($record, $user) {
            $record = TreatmentRecord::query()->findOrFail($record->id);
            $order = Order::query()->lockForUpdate()->findOrFail($record->orderService->order_id);
            $record = TreatmentRecord::query()->lockForUpdate()->findOrFail($record->id);

            if ($order->status !== Order::STATUS_IN_PROGRESS) {
                throw new BusinessRuleException('Timer hanya dapat dijalankan saat pesanan sedang dikerjakan.');
            }
            if ($record->isCompleted()) {
                throw new BusinessRuleException('Layanan ini sudah selesai. Buka kembali layanan untuk pengerjaan ulang.');
            }
            if (WorkLog::query()->where('treatment_record_id', $record->id)->whereNull('ended_at')->exists()) {
                throw new BusinessRuleException('Masih ada timer berjalan untuk layanan ini.');
            }
            if (WorkLog::query()->where('operator_id', $user->id)->whereNull('ended_at')->exists()) {
                throw new BusinessRuleException('Anda masih memiliki timer berjalan pada layanan lain. Hentikan terlebih dahulu.');
            }

            $log = WorkLog::query()->create([
                'order_id' => $order->id,
                'order_shoe_id' => $record->order_shoe_id,
                'order_service_id' => $record->order_service_id,
                'treatment_record_id' => $record->id,
                'operator_id' => $user->id,
                'started_at' => now(),
            ]);

            $record->update([
                'operator_id' => $user->id,
                'started_at' => $record->started_at ?? now(),
            ]);

            $this->logger->log(
                'worklog.started',
                'Timer dimulai untuk '.$record->orderService->service_name.' pada '.$order->order_number.'.',
                $record,
                ['work_log_id' => $log->id]
            );

            return $log;
        });
    }

    public function stop(WorkLog $log, User $user): WorkLog
    {
        return DB::transaction(function () use ($log, $user) {
            $log = WorkLog::query()->lockForUpdate()->findOrFail($log->id);
            if (! $log->isRunning()) {
                throw new BusinessRuleException('Timer ini sudah dihentikan.');
            }
            if (! $user->isOwner() && $log->operator_id !== $user->id) {
                throw new BusinessRuleException('Hanya operator yang menjalankan timer atau owner yang dapat menghentikannya.');
            }

            $endedAt = now();
            if ($endedAt->lessThan($log->started_at)) {
                $endedAt = $log->started_at->copy()->addSecond();
            }
            $duration = max(1, (int) $log->started_at->diffInSeconds($endedAt, false));
            $log->update([
                'ended_at' => $endedAt,
                'duration_seconds' => $duration,
            ]);

            $this->syncTreatmentDuration($log->treatment_record_id);

            $this->logger->log(
                'worklog.stopped',
                'Timer dihentikan untuk '.$log->orderService->service_name.' ('.format_duration($duration).').',
                $log->treatment
            );

            return $log->fresh();
        });
    }

    public function addManual(TreatmentRecord $record, Carbon $startedAt, Carbon $endedAt, ?string $notes, User $user): WorkLog
    {
        return DB::transaction(function () use ($record, $startedAt, $endedAt, $notes, $user) {
            $record = TreatmentRecord::query()->findOrFail($record->id);
            $order = Order::query()->lockForUpdate()->findOrFail($record->orderService->order_id);
            $record = TreatmentRecord::query()->lockForUpdate()->findOrFail($record->id);

            if ($order->status !== Order::STATUS_IN_PROGRESS) {
                throw new BusinessRuleException('Log waktu hanya dapat dicatat saat pesanan sedang dikerjakan.');
            }
            if ($record->isCompleted()) {
                throw new BusinessRuleException('Layanan ini sudah selesai. Buka kembali layanan untuk menambah log waktu.');
            }
            if ($endedAt->lessThanOrEqualTo($startedAt)) {
                throw new BusinessRuleException('Waktu selesai harus setelah waktu mulai.');
            }
            if ($endedAt->isFuture()) {
                throw new BusinessRuleException('Waktu selesai tidak boleh berada di masa depan.');
            }
            $duration = (int) $startedAt->diffInSeconds($endedAt, false);
            if ($duration < 60) {
                throw new BusinessRuleException('Durasi log manual minimal 1 menit.');
            }
            if ($duration > 12 * 3600) {
                throw new BusinessRuleException('Satu log manual maksimal 12 jam. Pecah menjadi beberapa log bila perlu.');
            }
            if (WorkLog::query()->where('treatment_record_id', $record->id)->whereNull('ended_at')->exists()) {
                throw new BusinessRuleException('Hentikan timer berjalan sebelum menambah log manual.');
            }
            if (WorkLog::query()->where('operator_id', $user->id)->whereNull('ended_at')->exists()) {
                throw new BusinessRuleException('Hentikan timer Anda yang sedang berjalan sebelum menambah log manual.');
            }

            $overlap = WorkLog::query()
                ->where('operator_id', $user->id)
                ->where('started_at', '<', $endedAt)
                ->where(function ($query) use ($startedAt) {
                    $query->whereNull('ended_at')->orWhere('ended_at', '>', $startedAt);
                })
                ->exists();
            if ($overlap) {
                throw new BusinessRuleException('Rentang waktu bertabrakan dengan log kerja Anda yang lain.');
            }

            $log = WorkLog::query()->create([
                'order_id' => $order->id,
                'order_shoe_id' => $record->order_shoe_id,
                'order_service_id' => $record->order_service_id,
                'treatment_record_id' => $record->id,
                'operator_id' => $user->id,
                'started_at' => $startedAt,
                'ended_at' => $endedAt,
                'duration_seconds' => $duration,
                'notes' => filled($notes) ? trim((string) $notes) : null,
            ]);

            $record->update(['operator_id' => $user->id]);
            $this->syncTreatmentDuration($record->id);

            $this->logger->log(
                'worklog.manual_added',
                'Log waktu manual '.format_duration($duration).' ditambahkan untuk '.$record->orderService->service_name.'.',
                $record,
                ['work_log_id' => $log->id]
            );

            return $log;
        });
    }

    public function closeRunningForOrder(Order $order, ?string $notes = null): void
    {
        $logs = WorkLog::query()
            ->where('order_id', $order->id)
            ->whereNull('ended_at')
            ->lockForUpdate()
            ->get();

        foreach ($logs as $log) {
            $endedAt = now();
            if ($endedAt->lessThan($log->started_at)) {
                $endedAt = $log->started_at->copy()->addSecond();
            }
            $duration = max(1, (int) $log->started_at->diffInSeconds($endedAt, false));
            $log->update([
                'ended_at' => $endedAt,
                'duration_seconds' => $duration,
                'notes' => $notes ?? $log->notes,
            ]);
            $this->syncTreatmentDuration($log->treatment_record_id);
        }
    }

    private function syncTreatmentDuration(int $treatmentRecordId): void
    {
        $total = (int) WorkLog::query()
            ->where('treatment_record_id', $treatmentRecordId)
            ->whereNotNull('ended_at')
            ->sum('duration_seconds');

        TreatmentRecord::query()->whereKey($treatmentRecordId)->update(['duration_seconds' => $total]);
    }
}

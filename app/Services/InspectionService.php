<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Inspection;
use App\Models\Order;
use App\Models\OrderShoe;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InspectionService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(OrderShoe $shoe, array $data, User $user): Inspection
    {
        return DB::transaction(function () use ($shoe, $data, $user) {
            $order = Order::query()->lockForUpdate()->findOrFail($shoe->order_id);
            if (! in_array($order->status, [Order::STATUS_NEW, Order::STATUS_INSPECTION], true)) {
                throw new BusinessRuleException('Inspeksi hanya dapat diubah sebelum pengajuan persetujuan.');
            }

            $inspection = Inspection::query()->updateOrCreate(
                ['order_shoe_id' => $shoe->id],
                [
                    'inspected_by' => $user->id,
                    'inspected_at' => now(),
                    'upper_condition' => $data['upper_condition'],
                    'midsole_condition' => $data['midsole_condition'],
                    'outsole_condition' => $data['outsole_condition'],
                    'stitching_condition' => $data['stitching_condition'],
                    'glue_condition' => $data['glue_condition'],
                    'other_damage_condition' => $data['other_damage_condition'],
                    'condition_grade' => $data['condition_grade'],
                    'damage_description' => filled($data['damage_description'] ?? null) ? trim((string) $data['damage_description']) : null,
                    'inspector_notes' => filled($data['inspector_notes'] ?? null) ? trim((string) $data['inspector_notes']) : null,
                    'recommendation_notes' => filled($data['recommendation_notes'] ?? null) ? trim((string) $data['recommendation_notes']) : null,
                ]
            );

            if ($order->status === Order::STATUS_NEW) {
                $order->update(['status' => Order::STATUS_INSPECTION]);
            }

            $this->logger->log(
                'inspection.saved',
                'Hasil inspeksi '.$shoe->label().' pada '.$order->order_number.' disimpan.',
                $order,
                ['order_shoe_id' => $shoe->id, 'grade' => $inspection->condition_grade]
            );

            return $inspection;
        });
    }
}

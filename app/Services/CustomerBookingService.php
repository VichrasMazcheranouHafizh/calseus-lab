<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\AppointmentSlot;
use App\Models\Customer;
use App\Models\CustomerAppointment;
use App\Models\CustomerAppointmentPhoto;
use App\Models\CustomerAppointmentService;
use App\Models\CustomerAppointmentShoe;
use App\Models\Service;
use App\Models\SystemSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerBookingService
{
    public function availableSlots(string $date): array
    {
        $day = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        if ($day->isPast() || ! in_array((int) $day->dayOfWeek, $this->openDays(), true)) {
            return [];
        }

        $this->ensureSlots($day);

        return AppointmentSlot::query()
            ->whereDate('starts_at', $day->toDateString())
            ->where('is_open', true)
            ->whereColumn('reserved_count', '<', 'capacity')
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->get()
            ->all();
    }

    /** @return list<AppointmentSlot> */
    public function availableSlotsForWindow(int $days = 21): array
    {
        $slots = [];
        for ($offset = 0; $offset <= $days; $offset++) {
            $slots = [...$slots, ...$this->availableSlots(now()->addDays($offset)->toDateString())];
        }

        return $slots;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Customer $customer, array $data): CustomerAppointment
    {
        $startsAt = Carbon::createFromFormat('Y-m-d H:i:s', $data['scheduled_at']);
        $this->ensureSlots($startsAt->copy()->startOfDay());

        return DB::transaction(function () use ($customer, $data, $startsAt): CustomerAppointment {
            $slot = AppointmentSlot::query()->where('starts_at', $startsAt)->lockForUpdate()->first();
            if (! $slot || ! $slot->hasCapacity()) {
                throw new BusinessRuleException('Slot tersebut baru saja penuh atau tidak tersedia. Silakan pilih jadwal lain.');
            }

            if ($data['appointment_type'] === 'meeting_point' && blank(SystemSetting::get('appointment_location'))) {
                throw new BusinessRuleException('Meeting point belum dikonfigurasi. Pilih drop-off atau pickup.');
            }

            if ($data['appointment_type'] === 'pickup' && ! $this->isPickupAreaSupported((string) ($data['area'] ?? ''))) {
                throw new BusinessRuleException('Area pickup belum termasuk area layanan. Silakan pilih drop-off atau hubungi Calseus Lab.');
            }

            $slot->increment('reserved_count');
            $appointment = CustomerAppointment::query()->create([
                'booking_number' => app(NumberGenerator::class)->bookingNumber(),
                'customer_id' => $customer->id,
                'appointment_slot_id' => $slot->id,
                'status' => CustomerAppointment::STATUS_PENDING,
                'appointment_type' => $data['appointment_type'],
                'area' => $data['area'] ?? null,
                'address' => $data['address'] ?? null,
                'location_notes' => $data['location_notes'] ?? null,
                'customer_notes' => $data['customer_notes'] ?? null,
                'inspection_requested' => (bool) ($data['inspection_requested'] ?? false),
            ]);

            foreach (array_values($data['shoes']) as $index => $shoeData) {
                $shoe = CustomerAppointmentShoe::query()->create([
                    'appointment_id' => $appointment->id,
                    'shoe_number' => $index + 1,
                    'shoe_type' => trim($shoeData['shoe_type']),
                    'brand' => filled($shoeData['brand'] ?? null) ? trim($shoeData['brand']) : null,
                    'model' => filled($shoeData['model'] ?? null) ? trim($shoeData['model']) : null,
                    'color' => filled($shoeData['color'] ?? null) ? trim($shoeData['color']) : null,
                    'material' => filled($shoeData['material'] ?? null) ? trim($shoeData['material']) : null,
                    'condition_notes' => filled($shoeData['condition_notes'] ?? null) ? trim($shoeData['condition_notes']) : null,
                    'service_unknown' => (bool) ($shoeData['service_unknown'] ?? false),
                ]);

                $serviceIds = array_unique(array_map('intval', $shoeData['service_ids'] ?? []));
                foreach (Service::query()->where('is_active', true)->whereIn('id', $serviceIds)->get() as $service) {
                    CustomerAppointmentService::query()->create([
                        'appointment_shoe_id' => $shoe->id,
                        'service_id' => $service->id,
                        'service_name' => $service->name,
                        'estimate_min' => $service->price_min,
                        'estimate_max' => $service->price_max,
                    ]);
                }

                foreach ($shoeData['photos'] ?? [] as $photo) {
                    if (! $photo instanceof UploadedFile) {
                        continue;
                    }
                    $filename = Str::uuid().'.'.$photo->extension();
                    $path = $photo->storeAs('appointments/'.$appointment->booking_number.'/shoe-'.$shoe->shoe_number, $filename, 'local');
                    CustomerAppointmentPhoto::query()->create([
                        'appointment_shoe_id' => $shoe->id,
                        'path' => $path,
                        'original_name' => $photo->getClientOriginalName(),
                        'mime' => $photo->getMimeType() ?: 'application/octet-stream',
                        'size' => $photo->getSize() ?: 0,
                    ]);
                }
            }

            return $appointment->fresh(['slot', 'shoes.services', 'shoes.photos']);
        });
    }

    public function cancel(CustomerAppointment $appointment): void
    {
        DB::transaction(function () use ($appointment): void {
            $appointment = CustomerAppointment::query()->lockForUpdate()->findOrFail($appointment->id);
            if (! in_array($appointment->status, [CustomerAppointment::STATUS_PENDING, CustomerAppointment::STATUS_CONFIRMED], true) || $appointment->order_id !== null) {
                throw new BusinessRuleException('Booking yang telah diproses menjadi pesanan tidak dapat dibatalkan dari portal.');
            }
            $slot = AppointmentSlot::query()->lockForUpdate()->findOrFail($appointment->appointment_slot_id);
            if ($slot->reserved_count > 0) {
                $slot->decrement('reserved_count');
            }
            $appointment->update(['status' => CustomerAppointment::STATUS_CANCELLED, 'cancelled_at' => now()]);
        });
    }

    public function releaseSlot(CustomerAppointment $appointment, string $newStatus): CustomerAppointment
    {
        return DB::transaction(function () use ($appointment, $newStatus): CustomerAppointment {
            $appointment = CustomerAppointment::query()->lockForUpdate()->findOrFail($appointment->id);
            if ($appointment->status !== CustomerAppointment::STATUS_PENDING) {
                throw new BusinessRuleException('Hanya booking yang menunggu konfirmasi dapat ditolak.');
            }
            $slot = AppointmentSlot::query()->lockForUpdate()->findOrFail($appointment->appointment_slot_id);
            if ($slot->reserved_count > 0) {
                $slot->decrement('reserved_count');
            }
            $appointment->update(['status' => $newStatus]);

            return $appointment->fresh();
        });
    }

    public function reschedule(CustomerAppointment $appointment, string $newStartsAt): CustomerAppointment
    {
        $startsAt = Carbon::createFromFormat('Y-m-d H:i:s', $newStartsAt);
        $this->ensureSlots($startsAt->copy()->startOfDay());

        return DB::transaction(function () use ($appointment, $startsAt): CustomerAppointment {
            $appointment = CustomerAppointment::query()->lockForUpdate()->findOrFail($appointment->id);
            if (! in_array($appointment->status, [CustomerAppointment::STATUS_PENDING, CustomerAppointment::STATUS_CONFIRMED], true) || $appointment->order_id) {
                throw new BusinessRuleException('Booking ini tidak dapat dijadwalkan ulang.');
            }
            $oldSlotId = (int) $appointment->appointment_slot_id;
            $newSlotId = (int) AppointmentSlot::query()->where('starts_at', $startsAt)->value('id');
            $slots = AppointmentSlot::query()
                ->whereIn('id', array_values(array_unique(array_filter([$oldSlotId, $newSlotId]))))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $oldSlot = $slots->get($oldSlotId);
            $newSlot = $newSlotId > 0 ? $slots->get($newSlotId) : null;
            if (! $newSlot || ($oldSlot?->id !== $newSlot->id && ! $newSlot->hasCapacity())) {
                throw new BusinessRuleException('Slot baru sudah penuh atau tidak tersedia.');
            }
            if ($oldSlot?->id !== $newSlot->id) {
                if ($oldSlot && $oldSlot->reserved_count > 0) {
                    $oldSlot->decrement('reserved_count');
                }
                $newSlot->increment('reserved_count');
            }
            $appointment->update([
                'appointment_slot_id' => $newSlot->id,
                'status' => CustomerAppointment::STATUS_PENDING,
                'confirmed_at' => null,
                'handled_by' => null,
            ]);

            return $appointment->fresh(['slot']);
        });
    }

    public function confirm(CustomerAppointment $appointment, int $staffId): CustomerAppointment
    {
        if ($appointment->status !== CustomerAppointment::STATUS_PENDING) {
            throw new BusinessRuleException('Hanya booking yang menunggu konfirmasi dapat dikonfirmasi.');
        }

        $appointment->update([
            'status' => CustomerAppointment::STATUS_CONFIRMED,
            'confirmed_at' => now(),
            'handled_by' => $staffId,
        ]);

        return $appointment->fresh(['slot']);
    }

    private function ensureSlots(Carbon $day): void
    {
        if (! in_array((int) $day->dayOfWeek, $this->openDays(), true)) {
            return;
        }
        $capacity = max(1, (int) SystemSetting::get('appointment_capacity', 2));
        $slots = collect($this->openHours())->map(function (string $time) use ($day, $capacity): array {
            return [
                'starts_at' => $day->copy()->setTimeFromTimeString($time)->toDateTimeString(),
                'capacity' => $capacity,
                'reserved_count' => 0,
                'is_open' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        })->all();

        if ($slots !== []) {
            DB::table('appointment_slots')->insertOrIgnore($slots);
        }
    }

    /** @return list<int> */
    private function openDays(): array
    {
        return array_values(array_unique(array_map('intval', explode(',', (string) SystemSetting::get('appointment_days', '1,2,3,4,5,6')))));
    }

    /** @return list<string> */
    private function openHours(): array
    {
        return array_values(array_unique(array_filter(explode(',', (string) SystemSetting::get('appointment_hours', '10:00,12:00,14:00,16:00')))));
    }

    private function isPickupAreaSupported(string $area): bool
    {
        $supported = array_map('trim', explode(',', mb_strtolower((string) SystemSetting::get('service_area', 'Surabaya Utara, Surabaya Barat'))));
        $area = mb_strtolower($area);

        foreach ($supported as $region) {
            if ($region !== '' && str_contains($area, $region)) {
                return true;
            }
        }

        return false;
    }
}

<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\CustomerAppointment;
use App\Models\CustomerAppointmentPhoto;
use App\Models\PassportPhoto;
use App\Services\ActivityLogger;
use App\Services\CustomerBookingService;
use App\Services\CustomerNotificationService;
use App\Services\OrderWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AppointmentAdminController extends Controller
{
    public function __construct(
        private readonly CustomerBookingService $bookings,
        private readonly OrderWorkflowService $orders,
        private readonly CustomerNotificationService $notifications,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', CustomerAppointment::STATUS_PENDING);
        $query = CustomerAppointment::query()->with(['customer', 'slot', 'order', 'shoes']);
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        return view('appointments.admin.index', [
            'appointments' => $query->latest()->paginate(15)->withQueryString(),
            'status' => $status,
            'statuses' => CustomerAppointment::STATUSES,
        ]);
    }

    public function show(CustomerAppointment $appointment): View
    {
        $appointment->load(['customer', 'slot', 'shoes.services', 'shoes.photos', 'order']);

        return view('appointments.admin.show', [
            'appointment' => $appointment,
            'rescheduleSlots' => $this->bookings->availableSlotsForWindow(20),
        ]);
    }

    public function photo(CustomerAppointmentPhoto $photo): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($photo->path), 404);

        return Storage::disk('local')->response($photo->path, basename($photo->path), [
            'Content-Type' => $photo->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function confirm(Request $request, CustomerAppointment $appointment): RedirectResponse
    {
        $appointment = $this->bookings->confirm($appointment, $request->user()->id);
        $this->logger->log('appointment.confirmed', 'Booking '.$appointment->booking_number.' dikonfirmasi.', $appointment);
        $this->notifications->send($appointment->customer, 'appointment_confirmed', 'Appointment dikonfirmasi', 'Jadwal '.$appointment->slot->starts_at->translatedFormat('j F Y pukul H:i').' telah dikonfirmasi.', route('portal.bookings.show', $appointment));

        return back()->with('success', 'Booking dikonfirmasi. Pelanggan dapat melihat detail jadwal.');
    }

    public function reject(CustomerAppointment $appointment): RedirectResponse
    {
        $this->bookings->releaseSlot($appointment, CustomerAppointment::STATUS_REJECTED);
        $this->logger->log('appointment.rejected', 'Booking '.$appointment->booking_number.' ditolak dan slot dilepas.', $appointment);
        $this->notifications->send($appointment->customer, 'appointment_rejected', 'Jadwal belum dapat dikonfirmasi', 'Hubungi Calseus Lab untuk memilih waktu alternatif.', route('portal.bookings.show', $appointment));

        return back()->with('success', 'Booking ditolak dan kapasitas slot dikembalikan.');
    }

    public function reschedule(Request $request, CustomerAppointment $appointment): RedirectResponse
    {
        $data = $request->validate(['scheduled_at' => ['required', 'date_format:Y-m-d H:i:s', 'after:now']]);
        $appointment = $this->bookings->reschedule($appointment, $data['scheduled_at']);
        $this->logger->log('appointment.rescheduled', 'Booking '.$appointment->booking_number.' dijadwalkan ulang.', $appointment);
        $this->notifications->send($appointment->customer, 'appointment_rescheduled', 'Permintaan perubahan jadwal', 'Booking dijadwalkan ulang dan menunggu konfirmasi kembali.', route('portal.bookings.show', $appointment));

        return back()->with('success', 'Jadwal booking diperbarui dan kembali menunggu konfirmasi tim.');
    }

    public function convert(Request $request, CustomerAppointment $appointment): RedirectResponse
    {
        $order = DB::transaction(function () use ($appointment, $request) {
            $appointment = CustomerAppointment::query()->lockForUpdate()->with(['shoes.services', 'shoes.photos', 'customer'])->findOrFail($appointment->id);
            if ($appointment->order_id) {
                return $appointment->order;
            }
            if ($appointment->status !== CustomerAppointment::STATUS_CONFIRMED) {
                throw new BusinessRuleException('Booking harus dikonfirmasi sebelum dibuat menjadi pesanan.');
            }

            $order = $this->orders->createOrder([
                'customer_id' => $appointment->customer_id,
                'customer_notes' => $appointment->customer_notes,
                'shoes' => $appointment->shoes->map(fn ($shoe) => [
                    'shoe_type' => trim($shoe->shoe_type.($shoe->model ? ' — '.$shoe->model : '')),
                    'brand' => $shoe->brand,
                    'material' => $shoe->material,
                    'color' => $shoe->color,
                ])->all(),
            ], $request->user());

            foreach ($appointment->shoes as $index => $appointmentShoe) {
                $orderShoe = $order->shoes->get($index);
                $appointmentShoe->update(['order_shoe_id' => $orderShoe->id]);
                $passport = $orderShoe->passport;

                foreach ($appointmentShoe->photos as $photo) {
                    $target = 'passports/'.$passport->passport_number.'/before/'.basename($photo->path);
                    if (Storage::disk('local')->exists($photo->path)) {
                        Storage::disk('local')->copy($photo->path, $target);
                        PassportPhoto::query()->create([
                            'care_passport_id' => $passport->id,
                            'type' => PassportPhoto::TYPE_BEFORE,
                            'path' => $target,
                            'original_name' => $photo->original_name,
                            'mime' => $photo->mime,
                            'size' => $photo->size,
                            'uploaded_by' => $request->user()->id,
                        ]);
                    }
                }
            }

            $appointment->update(['order_id' => $order->id, 'handled_by' => $request->user()->id]);
            $this->logger->log('appointment.converted', 'Booking '.$appointment->booking_number.' menjadi pesanan '.$order->order_number.'.', $appointment, ['order_id' => $order->id]);
            $this->notifications->send($appointment->customer, 'order_created', 'Pesanan Anda telah dibuat', 'Booking '.$appointment->booking_number.' sekarang dapat dipantau sebagai pesanan '.$order->order_number.'.', route('portal.orders.show', $order));

            return $order;
        });

        return redirect()->route('orders.show', $order)->with('success', 'Booking telah diproses menjadi pesanan. Lakukan pemeriksaan dan rekomendasi layanan melalui alur order.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAppointmentRequest;
use App\Models\CustomerAppointment;
use App\Models\CustomerAppointmentPhoto;
use App\Models\Service;
use App\Services\ActivityLogger;
use App\Services\CustomerBookingService;
use App\Services\CustomerNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerBookingController extends Controller
{
    public function __construct(
        private readonly CustomerBookingService $bookings,
        private readonly CustomerNotificationService $notifications,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $bookings = CustomerAppointment::query()
            ->where('customer_id', $request->user()->customer_id)
            ->with(['slot', 'shoes.services', 'order'])
            ->latest()
            ->paginate(10);

        return view('portal.bookings.index', compact('bookings'));
    }

    public function create(Request $request): View
    {
        $slotsByDate = collect($this->bookings->availableSlotsForWindow(20))->groupBy(fn ($slot) => $slot->starts_at->toDateString());
        $dates = $slotsByDate->keys();
        $slots = $dates->isNotEmpty() ? $slotsByDate->first() : collect();

        return view('portal.bookings.create', [
            'services' => Service::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'dates' => $dates,
            'slots' => $slots,
            'customer' => $request->user()->customer()->firstOrFail(),
            'meetingPointConfigured' => filled(setting('appointment_location')),
            'serviceArea' => setting('service_area', 'Surabaya Utara, Surabaya Barat'),
        ]);
    }

    public function slots(Request $request): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']]);

        return response()->json([
            'slots' => collect($this->bookings->availableSlots($data['date']))
                ->map(fn ($slot) => ['value' => $slot->starts_at->format('Y-m-d H:i:s'), 'label' => $slot->starts_at->format('H:i')])
                ->values(),
        ]);
    }

    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        $appointment = $this->bookings->create($request->user()->customer()->firstOrFail(), $request->validated());
        $this->logger->log('appointment.requested', 'Booking '.$appointment->booking_number.' diterima dan menunggu konfirmasi.', $appointment);
        $this->notifications->send(
            $request->user()->customer,
            'booking_received',
            'Permintaan booking diterima',
            'Booking '.$appointment->booking_number.' menunggu konfirmasi Calseus Lab.',
            route('portal.bookings.show', $appointment),
        );

        return redirect()->route('portal.bookings.show', $appointment)->with('success', 'Permintaan booking terkirim. Jadwal masih menunggu konfirmasi Calseus Lab.');
    }

    public function show(Request $request, CustomerAppointment $appointment): View
    {
        $this->authorizeCustomer($request, $appointment);
        $appointment->load(['slot', 'shoes.services', 'shoes.photos', 'order']);

        return view('portal.bookings.show', compact('appointment'));
    }

    public function cancel(Request $request, CustomerAppointment $appointment): RedirectResponse
    {
        $this->authorizeCustomer($request, $appointment);
        $this->bookings->cancel($appointment);
        $this->logger->log('appointment.cancelled', 'Pelanggan membatalkan booking '.$appointment->booking_number.'.', $appointment);

        return redirect()->route('portal.bookings.show', $appointment)->with('success', 'Booking dibatalkan.');
    }

    public function photo(Request $request, CustomerAppointmentPhoto $photo): StreamedResponse
    {
        $owned = CustomerAppointmentPhoto::query()
            ->whereKey($photo->id)
            ->whereHas('shoe.appointment', fn ($query) => $query->where('customer_id', $request->user()->customer_id))
            ->firstOrFail();
        abort_unless(Storage::disk('local')->exists($owned->path), 404);

        return Storage::disk('local')->response($owned->path, basename($owned->path), [
            'Content-Type' => $owned->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizeCustomer(Request $request, CustomerAppointment $appointment): void
    {
        abort_unless((int) $appointment->customer_id === (int) $request->user()->customer_id, 404);
    }
}

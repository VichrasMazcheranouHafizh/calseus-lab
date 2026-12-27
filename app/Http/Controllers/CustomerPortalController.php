<?php

namespace App\Http\Controllers;

use App\Models\CarePassport;
use App\Models\Customer;
use App\Models\CustomerAppointment;
use App\Models\Order;
use App\Models\PassportPhoto;
use App\Models\User;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerPortalController extends Controller
{
    public function __construct(private readonly PdfService $pdf) {}

    public function index(Request $request): View
    {
        $customer = $this->customerFor($request->user());
        $orders = $customer->orders()
            ->withCount('shoes')
            ->latest()
            ->paginate(8);

        return view('portal.dashboard', [
            'customer' => $customer,
            'orders' => $orders,
            'summary' => [
                'total' => $customer->orders()->count(),
                'active' => $customer->orders()->whereIn('status', Order::ACTIVE_STATUSES)->count(),
                'completed' => $customer->orders()->where('status', Order::STATUS_COMPLETED)->count(),
            ],
            'upcomingAppointments' => CustomerAppointment::query()
                ->where('customer_id', $customer->id)
                ->whereIn('status', [CustomerAppointment::STATUS_PENDING, CustomerAppointment::STATUS_CONFIRMED])
                ->whereHas('slot', fn ($query) => $query->where('starts_at', '>=', now()))
                ->with('slot')
                ->whereDoesntHave('order')
                ->orderBy('created_at')
                ->limit(3)
                ->get(),
            'latestOrders' => $customer->orders()->withCount('shoes')->latest()->limit(4)->get(),
        ]);
    }

    public function order(Request $request, Order $order): View
    {
        $order = $this->ownedOrder($request->user(), $order->id);
        $order->load([
            'shoes.passport.photos',
            'shoes.passport.qualityChecks',
            'shoes.orderServices',
            'payments',
        ]);

        return view('portal.orders.show', ['order' => $order]);
    }

    public function passport(Request $request, CarePassport $passport): View
    {
        $passport = $this->ownedPassport($request->user(), $passport->id);
        $passport->load([
            'shoe.order.customer',
            'shoe.inspection',
            'shoe.orderServices.treatmentRecord',
            'photos',
            'qualityChecks',
        ]);

        return view('portal.passports.show', [
            'passport' => $passport,
            'order' => $passport->shoe->order,
        ]);
    }

    public function invoicePdf(Request $request, Order $order): Response
    {
        $order = $this->ownedOrder($request->user(), $order->id);
        abort_if($order->approved_total === null && $order->status !== Order::STATUS_COMPLETED, 404);
        $order->load(['customer', 'shoes', 'orderServices', 'payments.recorder']);

        return $this->pdf->invoice($order)->download('Invoice-'.$order->order_number.'.pdf');
    }

    public function passportPdf(Request $request, CarePassport $passport): Response
    {
        $passport = $this->ownedPassport($request->user(), $passport->id);
        abort_if($passport->shoe->order->status === Order::STATUS_NEW, 404);

        return $this->pdf->passport($passport)->download($passport->passport_number.'.pdf');
    }

    public function photo(Request $request, PassportPhoto $photo): StreamedResponse
    {
        $photo = PassportPhoto::query()
            ->whereKey($photo->id)
            ->whereHas('passport.shoe.order', fn ($query) => $query->where('customer_id', $this->customerFor($request->user())->id))
            ->firstOrFail();

        abort_unless(Storage::disk('local')->exists($photo->path), 404);

        return Storage::disk('local')->response($photo->path, basename($photo->path), [
            'Content-Type' => $photo->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function customerFor(User $user): Customer
    {
        abort_if($user->customer_id === null, 403, 'Akun portal belum dihubungkan ke data pelanggan.');

        return $user->customer()->firstOrFail();
    }

    private function ownedOrder(User $user, int $orderId): Order
    {
        $customer = $this->customerFor($user);

        return Order::query()
            ->where('customer_id', $customer->id)
            ->whereKey($orderId)
            ->firstOrFail();
    }

    private function ownedPassport(User $user, int $passportId): CarePassport
    {
        $customer = $this->customerFor($user);

        return CarePassport::query()
            ->whereKey($passportId)
            ->whereHas('shoe.order', fn ($query) => $query->where('customer_id', $customer->id))
            ->with('shoe.order')
            ->firstOrFail();
    }
}

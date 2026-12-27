<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerReviewRequest;
use App\Models\CustomerReview;
use App\Models\Order;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerReviewController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): View
    {
        return view('portal.reviews.index', [
            'reviews' => CustomerReview::query()
                ->where('customer_id', $request->user()->customer_id)
                ->with('order')
                ->latest()
                ->paginate(12),
            'completedOrders' => Order::query()
                ->where('customer_id', $request->user()->customer_id)
                ->where('status', Order::STATUS_COMPLETED)
                ->whereDoesntHave('customerReview')
                ->latest('completed_at')
                ->get(),
        ]);
    }

    public function store(CustomerReviewRequest $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->customer_id, 404);
        abort_unless($order->status === Order::STATUS_COMPLETED, 403, 'Ulasan hanya dapat dikirim untuk pesanan yang selesai.');
        abort_if($order->customerReview()->exists(), 409, 'Pesanan ini sudah memiliki ulasan.');
        $data = $request->validated();

        $review = DB::transaction(fn () => CustomerReview::query()->create([
            'customer_id' => $request->user()->customer_id,
            'order_id' => $order->id,
            'rating' => $data['rating'],
            'title' => trim($data['title']),
            'body' => trim($data['body']),
            'is_visible' => false,
        ]));
        $this->logger->log('customer.review_submitted', 'Ulasan pelanggan dikirim untuk '.$order->order_number.' dan menunggu moderasi.', $review);

        return redirect()->route('portal.reviews.index')->with('success', 'Ulasan terkirim dan menunggu moderasi.');
    }
}

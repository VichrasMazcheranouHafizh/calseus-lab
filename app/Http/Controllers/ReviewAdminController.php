<?php

namespace App\Http\Controllers;

use App\Models\CustomerReview;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewAdminController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): View
    {
        $filter = (string) $request->query('status', 'pending');
        $query = CustomerReview::query()->with(['customer', 'order', 'responder'])->latest();
        if ($filter === 'pending') {
            $query->whereNull('moderated_at');
        } elseif ($filter === 'visible') {
            $query->where('is_visible', true);
        } elseif ($filter === 'hidden') {
            $query->where('is_visible', false)->whereNotNull('moderated_at');
        }

        return view('reviews.admin.index', [
            'reviews' => $query->paginate(20)->withQueryString(),
            'filter' => $filter,
        ]);
    }

    public function moderate(Request $request, CustomerReview $review): RedirectResponse
    {
        $data = $request->validate([
            'is_visible' => ['required', 'boolean'],
            'response' => ['nullable', 'string', 'max:1000'],
        ]);
        $review->update([
            'is_visible' => (bool) $data['is_visible'],
            'response' => filled($data['response'] ?? null) ? trim($data['response']) : null,
            'responded_by' => filled($data['response'] ?? null) ? $request->user()->id : null,
            'moderated_at' => now(),
        ]);
        $this->logger->log('review.moderated', 'Ulasan '.$review->id.' dimoderasi.', $review, ['is_visible' => (bool) $data['is_visible']]);

        return back()->with('success', 'Moderasi ulasan disimpan.');
    }
}

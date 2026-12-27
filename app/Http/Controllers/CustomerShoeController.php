<?php

namespace App\Http\Controllers;

use App\Models\OrderService;
use App\Models\OrderShoe;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerShoeController extends Controller
{
    public function index(Request $request): View
    {
        $shoes = OrderShoe::query()
            ->whereHas('order', fn ($query) => $query->where('customer_id', $request->user()->customer_id))
            ->with([
                'order',
                'passport',
                'orderServices' => fn ($query) => $query
                    ->whereIn('status', OrderService::INCLUDED_STATUSES)
                    ->orderBy('approved_at'),
            ])
            ->latest('id')
            ->paginate(12);

        return view('portal.shoes.index', compact('shoes'));
    }

    public function show(Request $request, OrderShoe $shoe): View
    {
        $shoe = $this->ownedShoe($request->user(), $shoe)
            ->load([
                'order',
                'inspection',
                'passport.photos',
                'passport.qualityChecks',
                'orderServices' => fn ($query) => $query->orderBy('approval_batch')->orderBy('id'),
                'orderServices.treatmentRecord.operator',
            ]);

        return view('portal.shoes.show', compact('shoe'));
    }

    private function ownedShoe(User $user, OrderShoe $shoe): OrderShoe
    {
        return OrderShoe::query()
            ->whereKey($shoe->id)
            ->whereHas('order', fn ($query) => $query->where('customer_id', $user->customer_id))
            ->firstOrFail();
    }
}

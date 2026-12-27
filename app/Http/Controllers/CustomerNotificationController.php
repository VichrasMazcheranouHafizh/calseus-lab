<?php

namespace App\Http\Controllers;

use App\Models\CustomerNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerNotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('portal.notifications.index', [
            'notifications' => CustomerNotification::query()
                ->where('customer_id', $request->user()->customer_id)
                ->latest()
                ->paginate(20),
        ]);
    }

    public function read(Request $request, CustomerNotification $notification): RedirectResponse
    {
        abort_unless($notification->customer_id === $request->user()->customer_id, 404);
        $notification->update(['read_at' => $notification->read_at ?? now()]);

        return $notification->url
            ? redirect($notification->url)
            : back()->with('success', 'Notifikasi ditandai telah dibaca.');
    }

    public function readAll(Request $request): RedirectResponse
    {
        CustomerNotification::query()
            ->where('customer_id', $request->user()->customer_id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai telah dibaca.');
    }
}

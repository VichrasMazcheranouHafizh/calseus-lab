<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $customer = $request->user()->customer()->firstOrFail();

        return view('portal.profile', compact('customer'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $customer = $user->customer()->firstOrFail();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'whatsapp' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:2000'],
            'area' => ['nullable', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($user, $customer, $data): void {
            $user->update([
                'name' => trim($data['name']),
                'email' => mb_strtolower(trim($data['email'])),
                'phone' => trim($data['whatsapp']),
            ]);
            $customer->update([
                'name' => trim($data['name']),
                'whatsapp' => trim($data['whatsapp']),
                'address' => filled($data['address'] ?? null) ? trim($data['address']) : null,
                'area' => filled($data['area'] ?? null) ? trim($data['area']) : null,
            ]);
        });

        return back()->with('success', 'Profil pelanggan berhasil diperbarui.');
    }
}

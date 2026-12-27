<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use App\Services\NumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CustomerRegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request, NumberGenerator $numbers): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'whatsapp' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
            'privacy_consent' => ['accepted'],
        ], [
            'privacy_consent.accepted' => 'Persetujuan kebijakan privasi wajib diberikan untuk membuat akun.',
            'email.unique' => 'Email ini sudah memiliki akun. Silakan masuk.',
        ]);

        $user = DB::transaction(function () use ($data, $numbers): User {
            $customer = Customer::query()->create([
                'customer_code' => $numbers->customerCode(),
                'name' => trim($data['name']),
                'whatsapp' => trim($data['whatsapp']),
                'category' => 'masyarakat_umum',
                'registered_at' => now()->toDateString(),
                'privacy_consented_at' => now(),
            ]);

            return User::query()->create([
                'customer_id' => $customer->id,
                'role_id' => Role::query()->where('slug', Role::CUSTOMER)->firstOrFail()->id,
                'name' => trim($data['name']),
                'email' => Str::lower(trim($data['email'])),
                'phone' => trim($data['whatsapp']),
                'password' => $data['password'],
                'is_active' => true,
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('portal.dashboard')->with('success', 'Akun pelanggan berhasil dibuat.');
    }
}

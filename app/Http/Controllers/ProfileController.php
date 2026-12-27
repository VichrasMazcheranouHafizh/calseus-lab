<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function updatePassword(PasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->update(['password' => $request->validated()['password']]);
        $this->logger->log('auth.password_changed', 'Pengguna '.$user->email.' mengubah kata sandi.', $user);

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }
}

@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <div class="mb-8 flex items-center gap-3 lg:hidden">
        @if ($logoUrl = brand_logo_url())
            <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-line bg-paper p-1">
                <img src="{{ $logoUrl }}" alt="{{ setting('store_name', 'Calseus Lab') }} logo" class="h-full w-full origin-[50%_35%] scale-[1.9] object-contain" width="40" height="40">
            </span>
        @else
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-ink-950 font-display text-3xl leading-none text-paper">C</span>
        @endif
        <div>
            <p class="font-display text-2xl leading-none text-ink-900">{{ setting('store_name', 'Calseus Lab') }}</p>
            <p class="mt-1 text-[10px] font-semibold tracking-[0.2em] text-ink-400 uppercase">Care Management</p>
        </div>
    </div>

    <p class="eyebrow">Akun Calseus Lab</p>
    <h2 class="mt-2 font-display text-4xl leading-tight text-ink-950">Selamat datang kembali.</h2>
    <p class="mt-2 text-sm text-ink-500">Masuk untuk melanjutkan ke portal pelanggan atau ruang kerja tim.</p>

    @if (session('success'))
        <x-alert tone="success" class="mt-6">{{ session('success') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert tone="error" class="mt-6">{{ session('error') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert tone="error" class="mt-6">{{ $errors->first() }}</x-alert>
    @endif

    @if (setting('demo_mode', '0') === '1')
        <div class="mt-6 flex items-start gap-2.5 rounded-xl border border-warn-200 bg-warn-50 px-3.5 py-3 text-xs leading-relaxed text-warn-700">
            <x-icon name="flask-conical" class="mt-0.5 h-4 w-4 shrink-0" />
            <p><span class="font-bold">Mode demonstrasi aktif.</span> Basis data berisi DATA DEMO, bukan transaksi nyata. Akun contoh tercantum di README.</p>
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="mt-7 space-y-4">
        @csrf
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input @error('email') input-invalid @enderror" placeholder="nama@calseuslab.id">
        </div>
        <div>
            <label for="password" class="label">Kata sandi</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="input @error('password') input-invalid @enderror" placeholder="••••••••••">
        </div>
        <label class="flex items-center gap-2 text-sm text-ink-600">
            <input type="checkbox" name="remember" value="1" class="checkbox" @checked(old('remember'))>
            Ingat saya di perangkat ini
        </label>
        <button type="submit" class="btn-primary w-full !py-2.5">
            Masuk ke sistem
            <x-icon name="arrow-right" class="h-4 w-4" />
        </button>
        <div class="flex items-center justify-between text-xs">
            <a href="{{ route('password.request') }}" class="font-semibold text-ink-600 underline underline-offset-4">Lupa kata sandi?</a>
            <a href="{{ route('register') }}" class="font-semibold text-olive-800 underline underline-offset-4">Daftar pelanggan</a>
        </div>
    </form>

    <p class="mt-8 text-xs leading-relaxed text-ink-400">
        Jangan bagikan kata sandi Anda. Pelanggan hanya dapat melihat informasi pesanan yang terhubung dengan akunnya.
    </p>
@endsection

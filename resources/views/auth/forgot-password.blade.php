@extends('layouts.guest')
@section('title', 'Atur Ulang Kata Sandi')
@section('content')
    <a href="{{ route('login') }}" class="text-xs font-semibold text-olive-800">← Kembali ke masuk</a>
    <p class="eyebrow mt-7">Pemulihan akun</p><h1 class="mt-2 font-display text-4xl">Lupa kata sandi?</h1>
    <p class="mt-3 text-sm leading-6 text-ink-500">Masukkan email akun. Jika akun tersedia, instruksi untuk mengatur ulang kata sandi akan dikirim melalui email.</p>
    @if (session('status'))<x-alert tone="success" class="mt-5">{{ session('status') }}</x-alert>@endif
    @if ($errors->any())<x-alert tone="error" class="mt-5">{{ $errors->first() }}</x-alert>@endif
    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">@csrf
        <div><label for="email" class="label">Email akun</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="input"></div>
        <button class="btn-primary w-full">Kirim tautan pemulihan</button>
    </form>
@endsection

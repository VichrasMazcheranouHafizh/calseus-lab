@extends('layouts.guest')
@section('title', 'Kata Sandi Baru')
@section('content')
    <p class="eyebrow">Pemulihan akun</p><h1 class="mt-2 font-display text-4xl">Buat kata sandi baru.</h1>
    @if ($errors->any())<x-alert tone="error" class="mt-5">{{ $errors->first() }}</x-alert>@endif
    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">@csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div><label for="email" class="label">Email</label><input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email" class="input"></div>
        <div><label for="password" class="label">Kata sandi baru</label><input id="password" name="password" type="password" required minlength="10" autocomplete="new-password" class="input"></div>
        <div><label for="password_confirmation" class="label">Ulangi kata sandi</label><input id="password_confirmation" name="password_confirmation" type="password" required minlength="10" autocomplete="new-password" class="input"></div>
        <button class="btn-primary w-full">Simpan kata sandi baru</button>
    </form>
@endsection

@extends('layouts.guest')
@section('title', 'Daftar Pelanggan')
@section('content')
    <a href="{{ route('home') }}" class="text-xs font-semibold text-olive-800">← Kembali ke Calseus Lab</a>
    <p class="eyebrow mt-7">Portal pelanggan</p>
    <h1 class="mt-2 font-display text-4xl leading-tight">Buat akun Anda.</h1>
    <p class="mt-2 text-sm leading-6 text-ink-500">Gunakan akun untuk membuat permintaan booking dan mengikuti informasi perawatan sepatu.</p>
    @if ($errors->any())<x-alert tone="error" class="mt-5">{{ $errors->first() }}</x-alert>@endif
    <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
        @csrf
        <div><label for="name" class="label">Nama lengkap</label><input id="name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" class="input @error('name') input-invalid @enderror"></div>
        <div><label for="whatsapp" class="label">Nomor WhatsApp</label><input id="whatsapp" name="whatsapp" type="tel" value="{{ old('whatsapp') }}" required maxlength="30" autocomplete="tel" class="input @error('whatsapp') input-invalid @enderror" placeholder="08xxxxxxxxxx"></div>
        <div><label for="email" class="label">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="input @error('email') input-invalid @enderror"></div>
        <div><label for="password" class="label">Kata sandi</label><input id="password" name="password" type="password" required minlength="10" autocomplete="new-password" class="input @error('password') input-invalid @enderror"><p class="help-text">Minimal 10 karakter, mengandung huruf dan angka.</p></div>
        <div><label for="password_confirmation" class="label">Ulangi kata sandi</label><input id="password_confirmation" name="password_confirmation" type="password" required minlength="10" autocomplete="new-password" class="input"></div>
        <label class="flex items-start gap-2.5 text-xs leading-5 text-ink-600"><input type="checkbox" name="privacy_consent" value="1" required @checked(old('privacy_consent')) class="checkbox mt-0.5"><span>Saya menyetujui data kontak dan informasi pesanan digunakan untuk mengelola pelayanan Calseus Lab. Foto sepatu digunakan untuk dokumentasi perawatan, bukan otomatis untuk materi promosi.</span></label>
        <button class="btn-primary w-full">Buat akun pelanggan</button>
    </form>
    <p class="mt-5 text-center text-xs text-ink-500">Sudah memiliki akun? <a href="{{ route('login') }}" class="font-semibold text-olive-800 underline">Masuk</a></p>
@endsection

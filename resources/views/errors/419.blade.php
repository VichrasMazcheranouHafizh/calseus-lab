@extends('layouts.guest')
@section('title', 'Sesi berakhir')
@section('content')
    <p class="eyebrow">Kode 419</p>
    <h2 class="mt-2 font-display text-4xl leading-tight text-ink-950">Sesi Anda telah berakhir.</h2>
    <p class="mt-3 text-sm leading-relaxed text-ink-500">
        Demi keamanan, formulir yang terlalu lama terbuka perlu dimuat ulang. Silakan masuk kembali lalu ulangi tindakan Anda.
    </p>
    <div class="mt-7">
        <a href="{{ route('login') }}" class="btn-primary">
            <x-icon name="log-in" class="h-4 w-4" />Masuk kembali
        </a>
    </div>
@endsection

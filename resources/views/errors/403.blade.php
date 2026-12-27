@php $status = $exception->getStatusCode() ?? 403; @endphp
@extends('layouts.guest')
@section('title', 'Akses ditolak')
@section('content')
    <p class="eyebrow">Kode {{ $status }}</p>
    <h2 class="mt-2 font-display text-4xl leading-tight text-ink-950">Akses tidak diizinkan.</h2>
    <p class="mt-3 text-sm leading-relaxed text-ink-500">
        Peran akun Anda tidak memiliki hak untuk membuka halaman ini. Bila Anda merasa memerlukan akses, hubungi owner Calseus Lab.
    </p>
    <div class="mt-7 flex flex-wrap gap-2">
        <a href="{{ auth()->check() ? auth()->user()->homeRoute() : route('login') }}" class="btn-primary">
            <x-icon name="arrow-left" class="h-4 w-4" />Kembali ke halaman utama
        </a>
        @auth
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-secondary">Keluar dari akun</button>
            </form>
        @endauth
    </div>
@endsection

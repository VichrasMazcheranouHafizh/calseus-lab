@extends('layouts.guest')
@section('title', 'Halaman tidak ditemukan')
@section('content')
    <p class="eyebrow">Kode 404</p>
    <h2 class="mt-2 font-display text-4xl leading-tight text-ink-950">Halaman tidak ditemukan.</h2>
    <p class="mt-3 text-sm leading-relaxed text-ink-500">
        Alamat yang Anda buka tidak tersedia, sudah dipindahkan, atau datanya tidak lagi dapat diakses dengan akun Anda.
    </p>
    <div class="mt-7">
        <a href="{{ auth()->check() ? auth()->user()->homeRoute() : route('login') }}" class="btn-primary">
            <x-icon name="arrow-left" class="h-4 w-4" />Kembali ke halaman utama
        </a>
    </div>
@endsection

@extends('layouts.guest')
@section('title', 'Kendala sistem')
@section('content')
    <p class="eyebrow">Kode 500</p>
    <h2 class="mt-2 font-display text-4xl leading-tight text-ink-950">Terjadi kendala pada sistem.</h2>
    <p class="mt-3 text-sm leading-relaxed text-ink-500">
        Permintaan Anda belum berhasil diproses. Tidak ada data yang dianggap tersimpan bila halaman ini muncul. Coba muat ulang beberapa saat lagi atau hubungi administrator.
    </p>
    <div class="mt-7">
        <a href="{{ auth()->check() ? auth()->user()->homeRoute() : route('login') }}" class="btn-primary">
            <x-icon name="arrow-left" class="h-4 w-4" />Kembali ke halaman utama
        </a>
    </div>
@endsection

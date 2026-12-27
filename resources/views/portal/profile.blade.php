@extends('layouts.portal')
@section('title', 'Profil Saya')
@section('content')
    <a href="{{ route('portal.dashboard') }}" class="text-xs font-semibold text-olive-800">← Kembali ke portal</a>
    <div class="mt-5"><p class="eyebrow">Profil pelanggan</p><h1 class="mt-1 font-display text-3xl">Informasi akun</h1></div>
    @if ($errors->any())<div class="alert-error mt-5">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('portal.profile.update') }}" class="card mt-6 max-w-2xl">
        @csrf @method('PUT')
        <div class="card-body grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label for="name" class="label">Nama lengkap</label><input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" required class="input"></div>
            <div><label for="email" class="label">Email</label><input id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required class="input"></div>
            <div><label for="whatsapp" class="label">WhatsApp</label><input id="whatsapp" name="whatsapp" type="tel" value="{{ old('whatsapp', $customer->whatsapp) }}" required class="input"></div>
            <div class="sm:col-span-2"><label for="area" class="label">Area / kecamatan</label><input id="area" name="area" value="{{ old('area', $customer->area) }}" class="input"></div>
            <div class="sm:col-span-2"><label for="address" class="label">Alamat</label><textarea id="address" name="address" rows="3" class="input">{{ old('address', $customer->address) }}</textarea></div>
        </div>
        <div class="flex justify-end border-t border-line px-5 py-4"><button class="btn-primary">Simpan profil</button></div>
    </form>
@endsection

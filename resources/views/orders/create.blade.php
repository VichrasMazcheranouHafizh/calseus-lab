@extends('layouts.app')

@section('title', 'Pesanan Baru')

@section('content')
    @php
        $initialShoes = old('shoes', [['shoe_type' => '', 'brand' => '', 'material' => '', 'color' => '', 'size' => '']]);
        $initialShoes = array_values(array_map(fn ($s) => [
            'shoe_type' => $s['shoe_type'] ?? '',
            'brand' => $s['brand'] ?? '',
            'material' => $s['material'] ?? '',
            'color' => $s['color'] ?? '',
            'size' => $s['size'] ?? '',
        ], $initialShoes));
    @endphp
    <x-page-header
        eyebrow="Intake pesanan"
        title="Pesanan baru"
        subtitle="Pilih pelanggan dan catat sepatu yang dititipkan. Setelah pesanan dibuat, lanjutkan inspeksi, foto before, dan rekomendasi layanan."
        :back="route('orders.index')"
        backLabel="Semua pesanan"
    />

    @if ($customers->isEmpty())
        <div class="card">
            <x-empty-state icon="user-x" title="Belum ada pelanggan aktif" description="Pesanan membutuhkan pelanggan. Tambahkan pelanggan terlebih dahulu, lalu kembali ke halaman ini.">
                <x-slot:action>
                    <a href="{{ route('customers.create') }}" class="btn-primary btn-sm"><x-icon name="user-plus" class="h-3.5 w-3.5" />Tambah pelanggan</a>
                </x-slot:action>
            </x-empty-state>
        </div>
    @else
        <form method="POST" action="{{ route('orders.store') }}" x-data="orderForm(@js($initialShoes))" class="space-y-5">
            @csrf
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Pelanggan & jadwal</h2>
                    <a href="{{ route('customers.create') }}" class="link-muted text-xs font-semibold">Pelanggan belum terdaftar? Tambahkan di sini</a>
                </div>
                <div class="card-body">
                    <div class="form-grid">
                        <div class="sm:col-span-2">
                            <label for="customer_id" class="label">Pelanggan <span class="text-danger-600">*</span></label>
                            <select id="customer_id" name="customer_id" required class="select @error('customer_id') input-invalid @enderror">
                                <option value="">— Pilih pelanggan —</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}" @selected((string) old('customer_id', $selectedCustomerId) === (string) $customer->id)>
                                        {{ $customer->name }} · {{ $customer->whatsapp }} · {{ $customer->customer_code }}
                                    </option>
                                @endforeach
                            </select>
                            @error('customer_id')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="estimated_completion_date" class="label">Estimasi selesai</label>
                            <input id="estimated_completion_date" name="estimated_completion_date" type="date" value="{{ old('estimated_completion_date') }}" min="{{ now()->format('Y-m-d') }}" class="input @error('estimated_completion_date') input-invalid @enderror">
                            <p class="help-text">Opsional. Dapat diperbarui selama pesanan berjalan.</p>
                            @error('estimated_completion_date')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">Total sepatu</label>
                            <p class="input flex items-center !bg-sand text-ink-600"><span x-text="shoes.length"></span>&nbsp;pasang (maksimal 10)</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="customer_notes" class="label">Catatan untuk pelanggan</label>
                            <textarea id="customer_notes" name="customer_notes" rows="2" maxlength="1000" class="textarea @error('customer_notes') input-invalid @enderror" placeholder="Permintaan khusus, keluhan, atau janji yang disampaikan ke pelanggan">{{ old('customer_notes') }}</textarea>
                            @error('customer_notes')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="internal_notes" class="label">Catatan internal</label>
                            <textarea id="internal_notes" name="internal_notes" rows="2" maxlength="1000" class="textarea @error('internal_notes') input-invalid @enderror" placeholder="Hanya terlihat oleh staf">{{ old('internal_notes') }}</textarea>
                            @error('internal_notes')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Sepatu yang dititipkan</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Setiap pasang sepatu mendapatkan Care Passport sendiri.</p>
                    </div>
                    <button type="button" class="btn-secondary btn-sm" x-on:click="addShoe()" x-bind:disabled="shoes.length >= 10">
                        <x-icon name="plus" class="h-3.5 w-3.5" />Tambah sepatu
                    </button>
                </div>
                <div class="card-body space-y-3">
                    @error('shoes')<p class="error-text !mt-0">{{ $message }}</p>@enderror
                    <template x-for="(shoe, index) in shoes" :key="index">
                        <div class="rounded-xl border border-line bg-canvas/60 p-4">
                            <div class="mb-3 flex items-center justify-between">
                                <p class="text-sm font-semibold text-ink-900">Sepatu #<span x-text="index + 1"></span></p>
                                <button type="button" class="btn-icon-danger btn-sm" x-show="shoes.length > 1" x-on:click="removeShoe(index)" title="Hapus sepatu" aria-label="Hapus sepatu">
                                    <x-icon name="trash-2" class="h-3.5 w-3.5" />
                                </button>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                                <div>
                                    <label class="label" :for="`shoe_type_${index}`">Jenis sepatu <span class="text-danger-600">*</span></label>
                                    <input :id="`shoe_type_${index}`" :name="`shoes[${index}][shoe_type]`" x-model="shoe.shoe_type" type="text" required maxlength="80" class="input" placeholder="Sneakers, boots, sandal…">
                                </div>
                                <div>
                                    <label class="label" :for="`brand_${index}`">Merek</label>
                                    <input :id="`brand_${index}`" :name="`shoes[${index}][brand]`" x-model="shoe.brand" type="text" maxlength="80" class="input" placeholder="Nike, Adidas, lokal…">
                                </div>
                                <div>
                                    <label class="label" :for="`material_${index}`">Bahan</label>
                                    <input :id="`material_${index}`" :name="`shoes[${index}][material]`" x-model="shoe.material" type="text" maxlength="80" class="input" placeholder="Kulit, kanvas, suede…">
                                </div>
                                <div>
                                    <label class="label" :for="`color_${index}`">Warna</label>
                                    <input :id="`color_${index}`" :name="`shoes[${index}][color]`" x-model="shoe.color" type="text" maxlength="50" class="input" placeholder="Putih, hitam…">
                                </div>
                                <div>
                                    <label class="label" :for="`size_${index}`">Ukuran</label>
                                    <input :id="`size_${index}`" :name="`shoes[${index}][size]`" x-model="shoe.size" type="text" maxlength="20" class="input" placeholder="42">
                                </div>
                            </div>
                        </div>
                    </template>
                    <p class="text-xs text-ink-500">Inspeksi kondisi, foto before, dan rekomendasi layanan dilakukan setelah pesanan tersimpan. Harga belum ditagihkan sampai pelanggan menyetujui rekomendasi.</p>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-line px-5 py-4 sm:flex-row sm:justify-end">
                    <a href="{{ route('orders.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">
                        <x-icon name="clipboard-plus" class="h-4 w-4" />Simpan pesanan & lanjut inspeksi
                    </button>
                </div>
            </div>
        </form>
    @endif
@endsection

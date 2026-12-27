<fieldset class="booking-shoe border-t border-line py-5">
    <div class="mb-4 flex items-center justify-between gap-3"><legend class="font-display text-xl">Sepatu <span data-shoe-number>{{ is_numeric($index) ? ((int) $index + 1) : '__NUMBER__' }}</span></legend>@if (! is_numeric($index) || (int) $index > 0)<button type="button" data-remove-shoe class="text-xs font-semibold text-danger-700">Hapus sepatu</button>@endif</div>
    <div class="grid gap-3 sm:grid-cols-2">
        <div><label class="label">Jenis sepatu *</label><input name="shoes[{{ $index }}][shoe_type]" required maxlength="80" class="input" placeholder="Sneakers, boots, loafers…" value="{{ old("shoes.$index.shoe_type") }}"></div>
        <div><label class="label">Brand</label><input name="shoes[{{ $index }}][brand]" maxlength="80" class="input" placeholder="Jika diketahui" value="{{ old("shoes.$index.brand") }}"></div>
        <div><label class="label">Model</label><input name="shoes[{{ $index }}][model]" maxlength="100" class="input" placeholder="Opsional" value="{{ old("shoes.$index.model") }}"></div>
        <div><label class="label">Warna</label><input name="shoes[{{ $index }}][color]" maxlength="50" class="input" placeholder="Opsional" value="{{ old("shoes.$index.color") }}"></div>
        <div><label class="label">Material</label><input name="shoes[{{ $index }}][material]" maxlength="80" class="input" placeholder="Pilih tidak tahu jika belum yakin" value="{{ old("shoes.$index.material") }}"></div>
        <div><label class="label">Foto kondisi awal</label><input name="shoes[{{ $index }}][photos][]" type="file" accept="image/jpeg,image/png,image/webp" multiple class="input py-2 text-xs"><p class="help-text">Maksimal 5 foto, 5 MB per foto. JPG, PNG, WebP.</p></div>
        <div class="sm:col-span-2"><label class="label">Kondisi atau keluhan</label><textarea name="shoes[{{ $index }}][condition_notes]" rows="2" maxlength="2000" class="input" placeholder="Ceritakan bagian yang ingin diperiksa">{{ old("shoes.$index.condition_notes") }}</textarea></div>
        <div class="sm:col-span-2">
            <span class="label">Layanan yang diminati</span>
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                @foreach ($services as $service)
                    <label class="flex items-start gap-2 border border-line px-3 py-2.5 text-xs">
                        <input type="checkbox" name="shoes[{{ $index }}][service_ids][]" value="{{ $service->id }}" class="checkbox mt-0.5">
                        <span><span class="font-semibold">{{ $service->name }}</span><span class="ml-2 text-ink-500">{{ $service->priceLabel() }}</span></span>
                    </label>
                @endforeach
            </div>
            <label class="mt-3 flex items-start gap-2 text-xs leading-5 text-ink-600"><input type="checkbox" name="shoes[{{ $index }}][service_unknown]" value="1" class="checkbox mt-0.5"><span>Saya membutuhkan pemeriksaan terlebih dahulu dan belum tahu layanan yang diperlukan.</span></label>
        </div>
    </div>
</fieldset>

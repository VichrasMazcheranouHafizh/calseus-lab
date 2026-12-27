@extends('layouts.portal')
@section('title', 'Booking Appointment')
@section('content')
    <a href="{{ route('portal.bookings.index') }}" class="text-xs font-semibold text-olive-800">← Booking saya</a>
    <div class="mt-5"><p class="eyebrow">Permintaan appointment</p><h1 class="mt-1 font-display text-3xl">Ceritakan sepatu Anda.</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-ink-600">Tim akan memeriksa permintaan dan mengonfirmasi jadwal. Booking berstatus menunggu sampai ada konfirmasi Calseus Lab.</p></div>
    @if ($errors->any())<div class="alert-error mt-5">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('portal.bookings.store') }}" enctype="multipart/form-data" class="mt-6 grid gap-7 lg:grid-cols-[1fr_20rem]">
        @csrf
        <div class="space-y-6">
            <section class="border-t-2 border-ink-950 pt-4">
                <p class="text-[10px] font-semibold tracking-widest text-ink-400 uppercase">01 · Jadwal &amp; penyerahan</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><label for="appointment_date" class="label">Tanggal pilihan</label><select id="appointment_date" class="select" @disabled($dates->isEmpty())>
                        @forelse ($dates as $date)<option value="{{ $date }}" @selected($loop->first)>{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l, j F Y') }}</option>@empty<option>Tidak ada slot tersedia</option>@endforelse
                    </select></div>
                    <div><label for="scheduled_at" class="label">Waktu</label><select id="scheduled_at" name="scheduled_at" required class="select">
                        @foreach ($slots as $slot)<option value="{{ $slot->starts_at->format('Y-m-d H:i:s') }}">{{ $slot->starts_at->format('H:i') }} WIB</option>@endforeach
                    </select></div>
                    <div class="sm:col-span-2"><label for="appointment_type" class="label">Metode penyerahan</label><select id="appointment_type" name="appointment_type" required class="select">
                        <option value="dropoff">Drop-off / penyerahan langsung</option><option value="pickup">Pickup / penjemputan (area: {{ $serviceArea }})</option>
                        @if ($meetingPointConfigured)<option value="meeting_point">Meeting point yang dikonfigurasi Calseus Lab</option>@endif
                    </select><p class="help-text">Permintaan jadwal belum final sampai disetujui tim.</p></div>
                    <div data-pickup-field class="hidden"><label for="area" class="label">Area / kecamatan pickup</label><input id="area" name="area" value="{{ old('area', $customer->area) }}" maxlength="120" class="input"></div>
                    <div data-pickup-field class="hidden"><label for="address" class="label">Alamat pickup</label><input id="address" name="address" value="{{ old('address', $customer->address) }}" maxlength="2000" class="input"></div>
                    <div class="sm:col-span-2"><label for="location_notes" class="label">Patokan lokasi</label><input id="location_notes" name="location_notes" value="{{ old('location_notes') }}" maxlength="500" class="input" placeholder="Opsional"></div>
                </div>
            </section>
            <section class="border-t-2 border-ink-950 pt-4">
                <div class="flex flex-wrap items-end justify-between gap-3"><div><p class="text-[10px] font-semibold tracking-widest text-ink-400 uppercase">02 · Informasi sepatu</p><p class="mt-1 text-xs text-ink-500">Hingga 5 pasang dalam satu permintaan.</p></div><button type="button" id="add-shoe" class="btn-secondary text-xs">Tambah sepatu</button></div>
                <div id="shoe-list" class="mt-2">@include('portal.bookings.shoe-fields', ['index' => 0])</div>
                <template id="shoe-template">@include('portal.bookings.shoe-fields', ['index' => '__INDEX__'])</template>
            </section>
            <section class="border-t-2 border-ink-950 pt-4"><p class="text-[10px] font-semibold tracking-widest text-ink-400 uppercase">03 · Catatan</p><label for="customer_notes" class="label mt-4">Informasi tambahan</label><textarea id="customer_notes" name="customer_notes" rows="3" maxlength="2000" class="input" placeholder="Waktu kontak yang nyaman atau konteks tambahan">{{ old('customer_notes') }}</textarea></section>
            <label class="flex items-start gap-2 text-xs leading-5 text-ink-600"><input type="checkbox" name="inspection_requested" value="1" class="checkbox mt-0.5"><span>Saya membutuhkan pemeriksaan kondisi terlebih dahulu. Tim akan menyampaikan rekomendasi dan estimasi biaya untuk disetujui sebelum treatment.</span></label>
            <button class="btn-primary w-full sm:w-auto">Kirim permintaan booking</button>
        </div>
        <aside class="h-fit border border-line bg-white p-5">
            <p class="text-[10px] font-semibold tracking-widest text-ink-400 uppercase">Sebelum dikirim</p>
            <p class="mt-3 font-display text-xl">Permintaan, bukan konfirmasi final.</p>
            <ul class="mt-3 list-disc space-y-2 pl-4 text-xs leading-5 text-ink-600"><li>Jadwal masih menunggu konfirmasi.</li><li>Harga final ditentukan setelah pemeriksaan.</li><li>Tidak ada treatment atau biaya sebelum persetujuan Anda.</li><li>Foto booking tersimpan privat untuk pemeriksaan operasional.</li></ul>
        </aside>
    </form>
    <script>
        (() => {
            const date = document.getElementById('appointment_date');
            const time = document.getElementById('scheduled_at');
            const type = document.getElementById('appointment_type');
            const pickupFields = document.querySelectorAll('[data-pickup-field]');
            const list = document.getElementById('shoe-list');
            const template = document.getElementById('shoe-template');
            let nextIndex = 1;
            date?.addEventListener('change', async () => {
                time.innerHTML = '<option value="">Memuat slot…</option>';
                try {
                    const response = await fetch(`{{ route('portal.bookings.slots') }}?date=${encodeURIComponent(date.value)}`, { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();
                    time.innerHTML = '';
                    payload.slots.forEach(slot => {
                        const option = document.createElement('option');
                        option.value = slot.value;
                        option.textContent = `${slot.label} WIB`;
                        time.append(option);
                    });
                    if (!payload.slots.length) time.innerHTML = '<option value="">Slot penuh atau tidak tersedia</option>';
                } catch { time.innerHTML = '<option value="">Gagal memuat slot</option>'; }
            });
            const updatePickup = () => pickupFields.forEach(field => field.classList.toggle('hidden', type.value !== 'pickup'));
            type?.addEventListener('change', updatePickup);
            updatePickup();
            document.getElementById('add-shoe')?.addEventListener('click', event => {
                if (list.querySelectorAll('.booking-shoe').length >= 5) return;
                const wrapper = document.createElement('div');
                wrapper.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++)).replaceAll('__NUMBER__', String(nextIndex));
                list.append(wrapper.firstElementChild);
                event.currentTarget.textContent = list.querySelectorAll('.booking-shoe').length >= 5 ? 'Maksimal 5 sepatu' : 'Tambah sepatu';
            });
            list?.addEventListener('click', event => {
                const button = event.target.closest('[data-remove-shoe]');
                if (!button) return;
                button.closest('.booking-shoe').remove();
                list.querySelectorAll('[data-shoe-number]').forEach((element, index) => element.textContent = index + 1);
            });
        })();
    </script>
@endsection

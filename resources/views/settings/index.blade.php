@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    @php
        $general = $groups->get('general', collect())->keyBy('key');
        $financial = $groups->get('financial', collect())->keyBy('key');
        $targets = $groups->get('targets', collect())->keyBy('key');
        $opening = $groups->get('opening', collect())->keyBy('key');
        $val = fn (string $key, string $default = '') => old($key, $general->get($key)?->value ?? $default);
        $num = fn (string $key, string $default = '') => old($key, $financial->get($key)?->value ?? $targets->get($key)?->value ?? $opening->get($key)?->value ?? $default);
        $openingDateValue = old('opening_balance_date', $openingDate ? $openingDate->format('Y-m-d') : '');
    @endphp

    <x-page-header
        eyebrow="Administrasi"
        title="Pengaturan"
        subtitle="Identitas usaha, tarif tenaga kerja pemilik, acuan target, dan saldo awal untuk laporan keuangan. Perubahan dicatat di log aktivitas."
    >
        <x-slot:actions>
            <a href="{{ route('reports.index') }}" class="btn-secondary"><x-icon name="file-bar-chart-2" class="h-4 w-4" />Laporan</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Status saldo awal" :value="$validated ? 'Tervalidasi' : 'Belum tervalidasi'" icon="shield-check" :tone="$validated ? 'olive' : 'warning'" :hint="$openingDate ? 'Per ' . format_date($openingDate) : 'Belum ada tanggal saldo awal'" />
        <x-stat label="Tarif tenaga kerja pemilik" :value="rupiah((float) ($financial->get('owner_hourly_rate')?->value ?? 15000)) . ' / jam'" icon="user-cog" hint="Estimasi nonkas untuk surplus ekonomi" />
        <x-stat label="Target mingguan" :value="($targets->get('target_weekly_shoes')?->value ?? '20') . ' pasang'" icon="target" hint="Acuan perencanaan, bukan transaksi aktual" />
        <x-stat label="Mode demonstrasi" :value="($general->get('demo_mode')?->value ?? '0') === '1' ? 'Aktif' : 'Nonaktif'" icon="flask-conical" :tone="($general->get('demo_mode')?->value ?? '0') === '1' ? 'warning' : 'default'" :hint="($general->get('demo_mode')?->value ?? '0') === '1' ? 'Data DEMO ditampilkan dengan label' : 'Tidak diubah dari halaman ini'" />
    </div>

    {{-- Form 1: identitas, tarif, target --}}
    <form method="POST" action="{{ route('settings.update') }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Identitas usaha</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Tampil di sidebar, halaman cetak, invoice, dan Care Passport.</p>
                </div>
                <x-icon name="store" class="h-4 w-4 text-ink-400" />
            </div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="store_name" class="label">Nama usaha <span class="text-danger-600">*</span></label>
                    <input id="store_name" name="store_name" type="text" value="{{ $val('store_name', 'Calseus Lab') }}" required maxlength="120" class="input @error('store_name') input-invalid @enderror">
                    @error('store_name')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="store_tagline" class="label">Tagline</label>
                    <input id="store_tagline" name="store_tagline" type="text" value="{{ $val('store_tagline', 'Shoe Care Management System') }}" maxlength="150" class="input @error('store_tagline') input-invalid @enderror">
                    @error('store_tagline')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="store_phone" class="label">Nomor WhatsApp usaha</label>
                    <input id="store_phone" name="store_phone" type="text" value="{{ $val('store_phone') }}" maxlength="30" class="input @error('store_phone') input-invalid @enderror" placeholder="08xxxxxxxxxx">
                    @error('store_phone')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="store_instagram" class="label">Akun Instagram</label>
                    <input id="store_instagram" name="store_instagram" type="text" value="{{ $val('store_instagram', '@calseus_lab') }}" maxlength="80" class="input @error('store_instagram') input-invalid @enderror" placeholder="@calseus_lab">
                    @error('store_instagram')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="store_address" class="label">Alamat / area layanan</label>
                    <textarea id="store_address" name="store_address" rows="2" maxlength="500" class="textarea @error('store_address') input-invalid @enderror" placeholder="Alamat usaha atau area layanan">{{ $val('store_address', 'Surabaya Utara') }}</textarea>
                    @error('store_address')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="service_area" class="label">Area layanan pelanggan</label>
                    <input id="service_area" name="service_area" value="{{ $val('service_area', 'Surabaya Utara, Surabaya Barat') }}" maxlength="255" class="input">
                    @error('service_area')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="appointment_capacity" class="label">Kapasitas per slot appointment</label>
                    <input id="appointment_capacity" name="appointment_capacity" type="number" min="1" max="50" value="{{ $val('appointment_capacity', '2') }}" required class="input">
                    @error('appointment_capacity')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="appointment_days" class="label">Hari operasional (0 Minggu, 6 Sabtu)</label>
                    <input id="appointment_days" name="appointment_days" value="{{ $val('appointment_days', '1,2,3,4,5,6') }}" required class="input" placeholder="1,2,3,4,5,6">
                    @error('appointment_days')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="appointment_hours" class="label">Jam appointment</label>
                    <input id="appointment_hours" name="appointment_hours" value="{{ $val('appointment_hours', '10:00,12:00,14:00,16:00') }}" required class="input" placeholder="10:00,12:00,14:00">
                    @error('appointment_hours')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="appointment_location" class="label">Lokasi drop-off / meeting point</label>
                    <textarea id="appointment_location" name="appointment_location" rows="2" maxlength="1000" class="textarea" placeholder="Lokasi yang boleh dibagikan kepada pelanggan setelah booking dikonfirmasi">{{ $val('appointment_location') }}</textarea>
                    <p class="help-text">Jangan masukkan alamat pribadi sebelum dipastikan aman untuk dibagikan.</p>
                    @error('appointment_location')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="payment_instructions" class="label">Instruksi pembayaran pelanggan</label>
                    <textarea id="payment_instructions" name="payment_instructions" rows="3" maxlength="2000" class="textarea" placeholder="Metode dan petunjuk transfer yang akan ditampilkan pada customer portal">{{ $val('payment_instructions') }}</textarea>
                    @error('payment_instructions')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="invoice_footer" class="label">Catatan kaki invoice</label>
                    <input id="invoice_footer" name="invoice_footer" type="text" value="{{ $val('invoice_footer', 'Terima kasih telah merawat sepatu Anda bersama Calseus Lab.') }}" maxlength="255" class="input @error('invoice_footer') input-invalid @enderror">
                    @error('invoice_footer')<p class="error-text">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        <div class="grid gap-5 xl:grid-cols-2">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Tarif tenaga kerja pemilik</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Dipakai untuk menghitung estimasi nilai waktu pemilik dari log waktu kerja. Bersifat nonkas dan tidak mengurangi arus kas.</p>
                    </div>
                    <x-icon name="user-cog" class="h-4 w-4 text-ink-400" />
                </div>
                <div class="card-body space-y-3">
                    <div>
                        <label for="owner_hourly_rate" class="label">Tarif per jam (Rp) <span class="text-danger-600">*</span></label>
                        <input id="owner_hourly_rate" name="owner_hourly_rate" type="number" min="0" step="any" value="{{ $num('owner_hourly_rate', '15000') }}" required class="input @error('owner_hourly_rate') input-invalid @enderror">
                        @error('owner_hourly_rate')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="rounded-xl bg-canvas px-3.5 py-3 text-[11px] leading-relaxed text-ink-500">
                        Contoh: 12 jam kerja tercatat per minggu × 4,33 minggu × Rp15.000 ≈ Rp780.000 per bulan sebagai estimasi nonkas. Angka ini muncul di laporan laba rugi sebagai pengurang surplus ekonomi, bukan pengeluaran kas.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Acuan &amp; target</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Angka proposal bisnis hanya menjadi pembanding perencanaan dan capaian target di dasbor. Tidak pernah dianggap transaksi aktual.</p>
                    </div>
                    <x-icon name="target" class="h-4 w-4 text-ink-400" />
                </div>
                <div class="card-body grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="baseline_weekly_shoes" class="label">Baseline pasang / minggu <span class="text-danger-600">*</span></label>
                        <input id="baseline_weekly_shoes" name="baseline_weekly_shoes" type="number" min="0" step="any" value="{{ $num('baseline_weekly_shoes', '17') }}" required class="input @error('baseline_weekly_shoes') input-invalid @enderror">
                        @error('baseline_weekly_shoes')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="target_weekly_shoes" class="label">Target pasang / minggu <span class="text-danger-600">*</span></label>
                        <input id="target_weekly_shoes" name="target_weekly_shoes" type="number" min="1" step="any" value="{{ $num('target_weekly_shoes', '20') }}" required class="input @error('target_weekly_shoes') input-invalid @enderror">
                        @error('target_weekly_shoes')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="baseline_weekly_revenue" class="label">Baseline omzet / minggu (Rp) <span class="text-danger-600">*</span></label>
                        <input id="baseline_weekly_revenue" name="baseline_weekly_revenue" type="number" min="0" step="any" value="{{ $num('baseline_weekly_revenue', '515000') }}" required class="input @error('baseline_weekly_revenue') input-invalid @enderror">
                        @error('baseline_weekly_revenue')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="target_weekly_revenue" class="label">Target omzet / minggu (Rp) <span class="text-danger-600">*</span></label>
                        <input id="target_weekly_revenue" name="target_weekly_revenue" type="number" min="0" step="any" value="{{ $num('target_weekly_revenue', '606000') }}" required class="input @error('target_weekly_revenue') input-invalid @enderror">
                        @error('target_weekly_revenue')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <p class="text-[11px] leading-relaxed text-ink-400 sm:col-span-2">Referensi proposal: 17 pasang/minggu ≈ Rp515.000 dan 20 pasang/minggu ≈ Rp606.000. Ubah bila asumsi bisnis berubah.</p>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary"><x-icon name="save" class="h-4 w-4" />Simpan pengaturan umum</button>
        </div>
    </form>

    {{-- Form 2: saldo awal --}}
    <div class="mt-8">
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <h2 class="font-display text-3xl leading-none text-ink-950">Saldo awal</h2>
            <x-badge :tone="$validated ? 'olive' : 'warning'">{{ $validated ? 'Tervalidasi & seimbang' : 'Belum tervalidasi' }}</x-badge>
        </div>
        <p class="mb-4 max-w-3xl text-xs leading-relaxed text-ink-500">
            Saldo awal adalah titik mulai pembukuan: kas, kewajiban, dan ekuitas pada tanggal tertentu. Persediaan dan aset tetap pada tanggal tersebut dihitung sistem dari data yang tercatat. Saldo awal dinyatakan tervalidasi bila <span class="font-semibold text-ink-700">Total Aset = Kewajiban + Ekuitas</span>. Tanpa validasi, neraca tidak ditampilkan dan laporan arus kas memakai saldo kas awal tetap.
        </p>

        <div class="grid gap-5 xl:grid-cols-[1.2fr_1fr]">
            <form method="POST" action="{{ route('settings.opening-balance.update') }}" class="card">
                @csrf
                @method('PUT')
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Input saldo awal</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Isi 0 bila tidak ada kewajiban. Tanggal tidak boleh di masa depan.</p>
                    </div>
                    <x-icon name="calendar-clock" class="h-4 w-4 text-ink-400" />
                </div>
                <div class="card-body grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="opening_cash_balance" class="label">Saldo kas awal (Rp) <span class="text-danger-600">*</span></label>
                        <input id="opening_cash_balance" name="opening_cash_balance" type="number" min="0" step="any" value="{{ $num('opening_cash_balance') }}" required class="input @error('opening_cash_balance') input-invalid @enderror" placeholder="0">
                        @error('opening_cash_balance')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="opening_balance_date" class="label">Tanggal saldo awal <span class="text-danger-600">*</span></label>
                        <input id="opening_balance_date" name="opening_balance_date" type="date" value="{{ $openingDateValue }}" required class="input @error('opening_balance_date') input-invalid @enderror">
                        @error('opening_balance_date')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="opening_liabilities" class="label">Kewajiban awal (Rp) <span class="text-danger-600">*</span></label>
                        <input id="opening_liabilities" name="opening_liabilities" type="number" min="0" step="any" value="{{ $num('opening_liabilities') }}" required class="input @error('opening_liabilities') input-invalid @enderror" placeholder="0">
                        @error('opening_liabilities')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="opening_equity" class="label">Ekuitas awal (Rp) <span class="text-danger-600">*</span></label>
                        <input id="opening_equity" name="opening_equity" type="number" min="0" step="any" value="{{ $num('opening_equity') }}" required class="input @error('opening_equity') input-invalid @enderror" placeholder="0">
                        @error('opening_equity')<p class="error-text">{{ $message }}</p>@enderror
                        <p class="help-text">Umumnya ekuitas awal = total aset awal − kewajiban awal agar seimbang.</p>
                    </div>
                    <div class="rounded-xl border border-line bg-canvas/50 px-3.5 py-3 text-[11px] leading-relaxed text-ink-500 sm:col-span-2">
                        Menyimpan saldo awal akan menandai ulang status validasi. Bila selisih tidak nol, saldo tetap tersimpan namun neraca belum ditampilkan. Semua transaksi tercatat sebelum tanggal saldo awal tidak dihitung dalam neraca.
                    </div>
                </div>
                <div class="flex justify-end border-t border-line px-5 py-4">
                    <button type="submit" class="btn-primary"><x-icon name="shield-check" class="h-4 w-4" />Simpan &amp; validasi saldo awal</button>
                </div>
            </form>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Pratinjau validasi</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Dihitung dari data tersimpan saat ini.</p>
                    </div>
                </div>
                @if (! $preview)
                    <x-empty-state icon="landmark" title="Belum ada saldo awal" description="Isi formulir saldo awal untuk melihat pratinjau kesimbangan aset, kewajiban, dan ekuitas." />
                @else
                    <div class="table-wrap">
                        <table class="table table-compact">
                            <tbody>
                                <tr><td class="text-ink-600">Kas</td><td class="text-right tabular-nums">{{ rupiah($preview['cash']) }}</td></tr>
                                <tr><td class="text-ink-600">Persediaan bahan</td><td class="text-right tabular-nums">{{ rupiah($preview['inventory']) }}</td></tr>
                                <tr><td class="text-ink-600">Aset tetap (nilai buku)</td><td class="text-right tabular-nums">{{ rupiah($preview['equipment']) }}</td></tr>
                                <tr class="bg-canvas"><td class="font-semibold text-ink-900">Total aset</td><td class="text-right font-semibold tabular-nums text-ink-900">{{ rupiah($preview['total_assets']) }}</td></tr>
                                <tr><td class="text-ink-600">Kewajiban awal</td><td class="text-right tabular-nums">{{ rupiah($preview['liabilities']) }}</td></tr>
                                <tr><td class="text-ink-600">Ekuitas awal</td><td class="text-right tabular-nums">{{ rupiah($preview['equity']) }}</td></tr>
                                <tr class="bg-canvas"><td class="font-semibold text-ink-900">Total kewajiban + ekuitas</td><td class="text-right font-semibold tabular-nums text-ink-900">{{ rupiah($preview['total_claims']) }}</td></tr>
                                <tr>
                                    <td class="font-semibold text-ink-900">Selisih</td>
                                    <td class="text-right font-bold tabular-nums {{ abs($preview['difference']) < 0.01 ? 'text-olive-700' : 'text-danger-700' }}">{{ rupiah($preview['difference']) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t border-line px-5 py-3.5 text-[11px] leading-relaxed text-ink-500">
                        @if (abs($preview['difference']) < 0.01 && $validated)
                            Saldo awal seimbang dan tervalidasi. <a href="{{ route('reports.balance-sheet') }}" class="link font-semibold">Lihat neraca</a>.
                        @elseif (abs($preview['difference']) < 0.01)
                            Saldo awal seimbang. Simpan ulang formulir saldo awal untuk menandai tervalidasi.
                        @else
                            Belum seimbang: aset {{ rupiah($preview['total_assets']) }} vs kewajiban + ekuitas {{ rupiah($preview['total_claims']) }}. Sesuaikan ekuitas awal atau periksa data persediaan/aset pada tanggal saldo awal.
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Insight Pemasaran')

@section('content')
    @php
        $attainment = $metrics['target_attainment_pct'];
        $attainmentBar = min(100, max(0, (float) ($attainment ?? 0)));
        $maxPopular = max(1, (int) collect($metrics['popular_services'])->max('qty'));
    @endphp

    <x-page-header
        eyebrow="Pemasaran"
        title="Insight pemasaran"
        :subtitle="'Periode ' . format_date($period['start']) . ' - ' . format_date($period['end']) . ' (' . $period['label'] . '). Ringkasan minat layanan, pelanggan, dan capaian target untuk bahan konten dan promo. Angka keuangan tidak ditampilkan di halaman ini.'"
    >
        <x-slot:actions>
            <a href="{{ route('marketing.contents.index') }}" class="btn-primary"><x-icon name="megaphone" class="h-4 w-4" />Konten &amp; promo</a>
            <a href="{{ route('services.index') }}" class="btn-secondary"><x-icon name="sparkles" class="h-4 w-4" />Katalog layanan</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-5 p-4">
        @include('partials.period-filter', ['period' => $period, 'action' => route('marketing.insights')])
    </div>

    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Pesanan masuk" :value="number_short($metrics['orders_count']) . ' pesanan'" icon="clipboard-list" :hint="number_short($metrics['shoes_count']) . ' pasang sepatu masuk'" />
        <x-stat label="Pelanggan aktif" :value="number_short($metrics['active_customers']) . ' pelanggan'" icon="users" :hint="number_short($metrics['new_customers']) . ' baru · ' . number_short($metrics['repeat_customers']) . ' berulang'" />
        <x-stat label="Tingkat berulang" :value="$metrics['repeat_rate'] !== null ? number_format($metrics['repeat_rate'], 1, ',', '.') . '%' : '-'" icon="repeat" tone="olive" hint="Pelanggan berulang dibanding pelanggan aktif" />
        <x-stat label="Capaian target pasang" :value="$attainment !== null ? number_format($attainment, 1, ',', '.') . '%' : '-'" icon="target" :tone="$attainment !== null && $attainment >= 100 ? 'olive' : 'default'" :hint="number_short($metrics['shoes_count']) . ' dari target ' . number_short($metrics['period_target'], 1) . ' pasang'" />
    </div>

    <div class="grid gap-5 xl:grid-cols-[1.4fr_1fr]">
        <div class="space-y-5">
            <div class="card overflow-hidden">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Layanan terpopuler</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Jumlah rekomendasi/permintaan layanan pada pesanan masuk periode ini. Estimasi nilai memakai harga katalog layanan.</p>
                    </div>
                    <span class="text-xs text-ink-500">{{ count($metrics['popular_services']) }} layanan</span>
                </div>
                @if (empty($metrics['popular_services']))
                    <x-empty-state icon="sparkles" title="Belum ada permintaan layanan" description="Belum ada rekomendasi layanan pada pesanan periode ini." />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($metrics['popular_services'] as $row)
                            <li class="px-5 py-3.5">
                                <div class="flex items-center justify-between gap-3 text-sm">
                                    <span class="font-semibold text-ink-900">{{ $row['service_name'] }}</span>
                                    <span class="shrink-0 text-xs tabular-nums text-ink-600">{{ number_short($row['qty']) }}× · est. {{ rupiah($row['estimated_value']) }}</span>
                                </div>
                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-sand">
                                    <div class="h-full rounded-full bg-ink-800" style="width: {{ max(4, round($row['qty'] / $maxPopular * 100)) }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Katalog layanan aktif</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Acuan harga untuk menyusun penawaran konten. Perubahan harga hanya dapat dilakukan owner.</p>
                    </div>
                </div>
                @if ($services->isEmpty())
                    <x-empty-state icon="sparkles" title="Belum ada layanan aktif" description="Layanan aktif akan tampil di sini setelah ditambahkan owner." />
                @else
                    <div class="table-wrap">
                        <table class="table table-compact">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Layanan</th>
                                    <th>Kategori</th>
                                    <th class="text-right">Kisaran harga</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($services as $service)
                                    <tr>
                                        <td class="font-mono text-xs text-ink-600">{{ $service->code }}</td>
                                        <td>
                                            <span class="block font-medium text-ink-900">{{ $service->name }}</span>
                                            <span class="text-[11px] text-ink-500">{{ $service->priceLabel() }}</span>
                                        </td>
                                        <td class="text-xs text-ink-600">{{ $service->categoryLabel() }}</td>
                                        <td class="text-right text-xs whitespace-nowrap tabular-nums text-ink-700">{{ $service->priceLabel() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-5">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Capaian target</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Target mingguan {{ number_short($metrics['target_weekly'], 1) }} pasang dari Pengaturan.</p>
                    </div>
                    <x-badge :tone="($attainment ?? 0) >= 100 ? 'olive' : (($attainment ?? 0) >= 60 ? 'warning' : 'neutral')">{{ $attainment !== null ? number_format($attainment, 1, ',', '.') . '%' : 'Belum diatur' }}</x-badge>
                </div>
                <div class="card-body space-y-3">
                    <div class="flex items-center justify-between text-xs text-ink-600">
                        <span>Pasang masuk <span class="font-semibold text-ink-900">{{ number_short($metrics['shoes_count']) }}</span></span>
                        <span>Target {{ number_short($metrics['period_target'], 1) }} pasang</span>
                    </div>
                    <div class="h-2.5 overflow-hidden rounded-full bg-sand">
                        <div class="h-full rounded-full {{ $attainmentBar >= 100 ? 'bg-olive-600' : 'bg-ink-800' }}" style="width: {{ $attainmentBar }}%"></div>
                    </div>
                    <p class="text-[11px] leading-relaxed text-ink-400">Target periode = target mingguan × {{ $metrics['days'] }} hari ÷ 7. Baseline proposal dan target hanya acuan perencanaan, bukan transaksi aktual.</p>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Aktivitas pelanggan</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Pelanggan dengan pesanan non-batal pada periode.</p>
                    </div>
                </div>
                <div class="card-body">
                    <dl class="grid grid-cols-2 gap-3 text-xs">
                        <div class="rounded-xl bg-canvas px-3.5 py-3">
                            <dt class="text-ink-500">Pelanggan aktif</dt>
                            <dd class="mt-1 text-xl font-semibold text-ink-900 tabular-nums">{{ number_short($metrics['active_customers']) }}</dd>
                        </div>
                        <div class="rounded-xl bg-canvas px-3.5 py-3">
                            <dt class="text-ink-500">Pelanggan baru</dt>
                            <dd class="mt-1 text-xl font-semibold text-ink-900 tabular-nums">{{ number_short($metrics['new_customers']) }}</dd>
                        </div>
                        <div class="rounded-xl bg-canvas px-3.5 py-3">
                            <dt class="text-ink-500">Pelanggan berulang</dt>
                            <dd class="mt-1 text-xl font-semibold text-ink-900 tabular-nums">{{ number_short($metrics['repeat_customers']) }}</dd>
                        </div>
                        <div class="rounded-xl bg-canvas px-3.5 py-3">
                            <dt class="text-ink-500">Tingkat berulang</dt>
                            <dd class="mt-1 text-xl font-semibold text-olive-700 tabular-nums">{{ $metrics['repeat_rate'] !== null ? number_format($metrics['repeat_rate'], 1, ',', '.') . '%' : '-' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Ide konten cepat</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Pancingan konten dari data periode ini.</p>
                    </div>
                </div>
                <div class="card-body">
                    <ul class="space-y-2.5 text-xs leading-relaxed text-ink-600">
                        @if (! empty($metrics['popular_services']) && isset($metrics['popular_services'][0]))
                            <li class="flex items-start gap-2"><x-icon name="sparkles" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-olive-700" /><span>Buat konten edukasi untuk layanan terpopuler: <span class="font-semibold text-ink-900">{{ $metrics['popular_services'][0]['service_name'] }}</span>.</span></li>
                        @endif
                        @if ($metrics['repeat_customers'] > 0)
                            <li class="flex items-start gap-2"><x-icon name="repeat" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-olive-700" /><span>{{ number_short($metrics['repeat_customers']) }} pelanggan berulang pada periode ini — angkat testimoni atau program perawatan rutin.</span></li>
                        @endif
                        @if ($metrics['new_customers'] > 0)
                            <li class="flex items-start gap-2"><x-icon name="user-plus" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-olive-700" /><span>Sambut {{ number_short($metrics['new_customers']) }} pelanggan baru dengan konten pengenalan alur Care Passport.</span></li>
                        @endif
                        <li class="flex items-start gap-2"><x-icon name="megaphone" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-olive-700" /><span>Jadwalkan promo di halaman <a href="{{ route('marketing.contents.index') }}" class="link font-semibold">Konten &amp; Promo</a> dan tandai status Terbit saat tayang.</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

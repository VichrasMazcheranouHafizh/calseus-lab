@php
    $user = auth()->user();
    $isOwner = $user->isOwner();
    $isOps = $user->hasAnyRole(['owner', 'operator']);
    $isFinance = $user->hasAnyRole(['owner', 'finance']);
    $isMarketing = $user->hasAnyRole(['owner', 'marketing']);
    $isOpsOrFinance = $user->hasAnyRole(['owner', 'operator', 'finance']);
    $storeName = setting('store_name', 'Calseus Lab');
    $logoUrl = brand_logo_url();
    $waitingCount = $isOps ? \App\Models\Order::query()->where('status', \App\Models\Order::STATUS_WAITING_APPROVAL)->count() : 0;
    $qcCount = $isOps ? \App\Models\Order::query()->where('status', \App\Models\Order::STATUS_QUALITY_CONTROL)->count() : 0;
    $lowStockCount = ($isOwner || $user->isFinance()) ? \App\Models\Material::query()->where('is_active', true)->whereColumn('stock', '<=', 'min_stock')->count() : 0;
    $currentDate = now()->locale('id')->translatedFormat('l, j F Y');
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dasbor') — {{ $storeName }}</title>
    @if ($logoUrl)
        <link rel="icon" href="{{ $logoUrl }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased">
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:rounded-lg focus:bg-ink-900 focus:px-4 focus:py-2 focus:text-sm focus:text-paper">Lewati ke konten</a>
<div x-data="{ sidebarOpen: false }" class="min-h-screen lg:flex">
    {{-- Mobile overlay --}}
    <div x-show="sidebarOpen" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-ink-950/60 lg:hidden" x-on:click="sidebarOpen = false"></div>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-50 flex w-[272px] -translate-x-full flex-col bg-ink-950 text-ink-200 transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:shrink-0 lg:translate-x-0"
           :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
        <div class="flex items-center justify-between px-5 pt-5 pb-4">
            <a href="{{ $user->homeRoute() }}" class="flex items-center gap-3">
                @if ($logoUrl)
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-paper p-0.5 shadow-sm">
                        <img src="{{ $logoUrl }}" alt="{{ $storeName }} logo" class="h-full w-full origin-[50%_35%] scale-[1.9] object-contain" width="40" height="40">
                    </span>
                @else
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-paper font-display text-[26px] leading-none text-ink-950">C</span>
                @endif
                <span>
                    <span class="block font-display text-[22px] leading-none text-paper">{{ $storeName }}</span>
                    <span class="mt-1 block text-[9.5px] font-semibold tracking-[0.2em] text-ink-400 uppercase">Care Management</span>
                </span>
            </a>
            <button type="button" class="btn-icon text-ink-300 hover:bg-white/10 hover:text-white lg:hidden" x-on:click="sidebarOpen = false" aria-label="Tutup menu">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <nav class="scrollbar-none flex-1 overflow-y-auto px-3 pb-4" aria-label="Navigasi utama">
            <div class="nav-section !pt-2">Ringkasan</div>
            @if ($isOpsOrFinance)
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'nav-link-active' : '' }}">
                    <x-icon name="layout-dashboard" class="h-4 w-4" />Dasbor
                </a>
            @endif
            @if ($isMarketing)
                <a href="{{ route('marketing.insights') }}" class="nav-link {{ request()->routeIs('marketing.insights') ? 'nav-link-active' : '' }}">
                    <x-icon name="trending-up" class="h-4 w-4" />Insight Pemasaran
                </a>
                <a href="{{ route('reviews.admin.index') }}" class="nav-link {{ request()->routeIs('reviews.admin.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="message-square-heart" class="h-4 w-4" />Ulasan pelanggan
                </a>
            @endif

            @if ($isOps)
                <div class="nav-section">Operasional</div>
                <a href="{{ route('orders.index') }}" class="nav-link {{ request()->routeIs('orders.*') && ! request()->routeIs('orders.create') ? 'nav-link-active' : '' }}">
                    <x-icon name="clipboard-list" class="h-4 w-4" />Pesanan
                    @if ($waitingCount > 0)
                        <span class="ml-auto rounded-full bg-warn-500/20 px-1.5 py-0.5 text-[10px] font-semibold text-warn-200">{{ $waitingCount }}</span>
                    @endif
                </a>
                <a href="{{ route('customers.index') }}" class="nav-link {{ request()->routeIs('customers.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="users" class="h-4 w-4" />Pelanggan
                </a>
                <a href="{{ route('appointments.index') }}" class="nav-link {{ request()->routeIs('appointments.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="calendar-days" class="h-4 w-4" />Appointment
                </a>
                @if ($user->isOwner())
                    <a href="{{ route('reviews.admin.index') }}" class="nav-link {{ request()->routeIs('reviews.admin.*') ? 'nav-link-active' : '' }}">
                        <x-icon name="message-square-heart" class="h-4 w-4" />Ulasan pelanggan
                    </a>
                @endif
                <a href="{{ route('work.index') }}" class="nav-link {{ request()->routeIs('work.*') || request()->routeIs('treatments.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="hammer" class="h-4 w-4" />Papan Pengerjaan
                </a>
                <a href="{{ route('qc.index') }}" class="nav-link {{ request()->routeIs('qc.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="shield-check" class="h-4 w-4" />Quality Control
                    @if ($qcCount > 0)
                        <span class="ml-auto rounded-full bg-white/10 px-1.5 py-0.5 text-[10px] font-semibold text-ink-100">{{ $qcCount }}</span>
                    @endif
                </a>
                <a href="{{ route('sop.index') }}" class="nav-link {{ request()->routeIs('sop.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="list-checks" class="h-4 w-4" />Template SOP
                </a>
            @endif

            @if ($user->isFinance())
                <div class="nav-section">Pesanan & Pelanggan</div>
                <a href="{{ route('orders.index') }}" class="nav-link {{ request()->routeIs('orders.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="clipboard-list" class="h-4 w-4" />Pesanan
                </a>
                <a href="{{ route('customers.index') }}" class="nav-link {{ request()->routeIs('customers.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="users" class="h-4 w-4" />Pelanggan
                </a>
            @endif

            @if ($isFinance)
                <div class="nav-section">Keuangan</div>
                <a href="{{ route('payments.index') }}" class="nav-link {{ request()->routeIs('payments.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="wallet" class="h-4 w-4" />Pembayaran
                </a>
                <a href="{{ route('payment-submissions.index') }}" class="nav-link {{ request()->routeIs('payment-submissions.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="file-check-2" class="h-4 w-4" />Verifikasi bukti
                </a>
                <a href="{{ route('expenses.index') }}" class="nav-link {{ request()->routeIs('expenses.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="receipt" class="h-4 w-4" />Pengeluaran
                </a>
                <a href="{{ route('assets.index') }}" class="nav-link {{ request()->routeIs('assets.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="package-open" class="h-4 w-4" />Aset
                </a>
                <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="file-bar-chart-2" class="h-4 w-4" />Laporan
                </a>
            @endif

            <div class="nav-section">Persediaan & Layanan</div>
            @if ($isOpsOrFinance)
                <a href="{{ route('materials.index') }}" class="nav-link {{ request()->routeIs('materials.*') && ! request()->routeIs('materials.create') ? 'nav-link-active' : '' }}">
                    <x-icon name="boxes" class="h-4 w-4" />Bahan & Stok
                    @if ($lowStockCount > 0)
                        <span class="ml-auto rounded-full bg-danger-500/25 px-1.5 py-0.5 text-[10px] font-semibold text-danger-100">{{ $lowStockCount }}</span>
                    @endif
                </a>
            @endif
            @if ($isFinance)
                <a href="{{ route('inventory.movements') }}" class="nav-link {{ request()->routeIs('inventory.movements') ? 'nav-link-active' : '' }}">
                    <x-icon name="arrow-left-right" class="h-4 w-4" />Mutasi Stok
                </a>
                <a href="{{ route('suppliers.index') }}" class="nav-link {{ request()->routeIs('suppliers.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="truck" class="h-4 w-4" />Pemasok
                </a>
            @endif
            <a href="{{ route('services.index') }}" class="nav-link {{ request()->routeIs('services.*') ? 'nav-link-active' : '' }}">
                <x-icon name="sparkles" class="h-4 w-4" />Katalog Layanan
            </a>

            @if ($isMarketing)
                <div class="nav-section">Pemasaran</div>
                <a href="{{ route('marketing.contents.index') }}" class="nav-link {{ request()->routeIs('marketing.contents.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="megaphone" class="h-4 w-4" />Konten & Promo
                </a>
            @endif

            @if ($isOwner)
                <div class="nav-section">Administrasi</div>
                <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="user-cog" class="h-4 w-4" />Pengguna & Peran
                </a>
                <a href="{{ route('settings.index') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="settings" class="h-4 w-4" />Pengaturan
                </a>
                <a href="{{ route('activity.index') }}" class="nav-link {{ request()->routeIs('activity.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="scroll-text" class="h-4 w-4" />Log Aktivitas
                </a>
            @endif
        </nav>

        <div class="border-t border-white/10 p-4">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-beige text-xs font-bold text-ink-900">{{ $user->initials() }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[13px] font-semibold text-paper">{{ $user->name }}</p>
                    <p class="truncate text-[11px] text-ink-400">{{ $user->roleLabel() }}</p>
                </div>
                <a href="{{ route('profile.edit') }}" class="btn-icon text-ink-300 hover:bg-white/10 hover:text-white" title="Profil & kata sandi" aria-label="Profil & kata sandi">
                    <x-icon name="key-round" class="h-4 w-4" />
                </a>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg border border-white/10 px-3 py-2 text-xs font-semibold text-ink-200 transition hover:bg-white/5 hover:text-white">
                    <x-icon name="log-out" class="h-3.5 w-3.5" />Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Main --}}
    <div class="flex min-h-screen min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 border-b border-line bg-canvas/90 backdrop-blur-sm lg:hidden">
            <div class="flex h-14 items-center justify-between gap-3 px-4">
                <button type="button" class="btn-icon -ml-1" x-on:click="sidebarOpen = true" aria-label="Buka menu">
                    <x-icon name="menu" class="h-5 w-5" />
                </button>
                <span class="font-display text-xl leading-none text-ink-900">{{ $storeName }}</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-ink-900 text-[11px] font-bold text-paper">{{ $user->initials() }}</span>
            </div>
        </header>

        <div class="hidden items-center justify-between gap-4 px-6 pt-5 lg:flex xl:px-10">
            <p class="flex items-center gap-2 text-xs font-medium text-ink-400">
                <x-icon name="calendar-days" class="h-3.5 w-3.5" />{{ $currentDate }}
            </p>
            <div class="flex items-center gap-3">
                @if ($isOpsOrFinance)
                    <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-ink-500 transition hover:text-ink-900">
                        <x-icon name="shield-check" class="h-3.5 w-3.5" />{{ $user->roleLabel() }}
                    </a>
                @endif
            </div>
        </div>

        @if (setting('demo_mode', '0') === '1')
            <div class="px-4 pt-4 sm:px-6 xl:px-10">
                <div class="flex items-start gap-3 rounded-xl border border-warn-200 bg-warn-50 px-4 py-3 text-xs leading-relaxed text-warn-700">
                    <x-icon name="flask-conical" class="mt-0.5 h-4 w-4 shrink-0" />
                    <p><span class="font-bold">Mode demonstrasi.</span> Seluruh angka, pesanan, pelanggan, dan transaksi pada basis data ini adalah <span class="font-bold">DATA DEMO</span> untuk uji coba — bukan transaksi nyata Calseus Lab. Nonaktifkan dengan menjalankan ulang seeder tanpa <code class="rounded bg-white/60 px-1">SEED_DEMO_DATA</code>.</p>
                </div>
            </div>
        @endif

        <main id="main-content" class="flex-1 px-4 py-5 sm:px-6 lg:pt-5 xl:px-10">
            @if (session('success'))
                <x-alert tone="success" dismissible class="mb-5">{{ session('success') }}</x-alert>
            @endif
            @if (session('warning'))
                <x-alert tone="warning" dismissible class="mb-5">{{ session('warning') }}</x-alert>
            @endif
            @if (session('error'))
                <x-alert tone="error" dismissible class="mb-5">{{ session('error') }}</x-alert>
            @endif
            @if ($errors->any())
                <x-alert tone="error" dismissible class="mb-5">
                    <p class="font-semibold">Periksa kembali isian berikut:</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            @yield('content')
        </main>

        <footer class="px-4 pb-6 text-center text-[11px] text-ink-400 sm:px-6 lg:flex lg:items-center lg:justify-between lg:text-left xl:px-10">
            <p>{{ $storeName }} · Shoe Care Management System</p>
            <p class="mt-1 lg:mt-0">Zona waktu Asia/Jakarta · Berkas pelanggan bersifat rahasia</p>
        </footer>
    </div>
</div>

{{-- Confirm dialog --}}
<div x-data="confirmDialog" x-on:confirm-dialog.window="open = true; message = $event.detail.message; onConfirm = $event.detail.onConfirm" x-cloak>
    <div x-show="open" x-transition.opacity class="fixed inset-0 z-[80] bg-ink-950/55" x-on:click="open = false"></div>
    <div x-show="open" x-transition class="fixed inset-x-4 top-1/2 z-[90] mx-auto max-w-md -translate-y-1/2 rounded-2xl border border-line bg-paper p-6 shadow-pop" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
        <div class="flex items-start gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-warn-50 text-warn-600">
                <x-icon name="triangle-alert" class="h-4 w-4" />
            </span>
            <div class="min-w-0 flex-1">
                <h2 id="confirm-title" class="text-base font-semibold text-ink-900">Konfirmasi tindakan</h2>
                <p class="mt-1.5 text-sm leading-relaxed text-ink-600" x-text="message"></p>
            </div>
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" class="btn-secondary" x-on:click="open = false">Batal</button>
            <button type="button" class="btn-primary" x-on:click="confirm()">Ya, lanjutkan</button>
        </div>
    </div>
</div>

{{-- Toast stack --}}
<div x-data="toastStack" x-on:toast.window="push($event.detail)" class="pointer-events-none fixed inset-x-0 bottom-4 z-[95] flex flex-col items-center gap-2 px-4 sm:right-5 sm:left-auto sm:items-end">
    <template x-for="toast in toasts" :key="toast.id">
        <div class="pointer-events-auto flex max-w-sm items-start gap-3 rounded-xl border border-white/10 bg-ink-950 px-4 py-3 text-sm text-paper shadow-pop" x-transition>
            <span x-text="toast.message" class="min-w-0 flex-1"></span>
            <button type="button" x-on:click="remove(toast.id)" class="mt-0.5 opacity-60 hover:opacity-100" aria-label="Tutup notifikasi">
                <x-icon name="x" class="h-3.5 w-3.5" />
            </button>
        </div>
    </template>
</div>
@stack('scripts')
</body>
</html>

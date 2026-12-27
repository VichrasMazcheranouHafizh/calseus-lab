<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dokumen') — {{ setting('store_name', 'Calseus Lab') }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 12mm; }
        @media print {
            .print-toolbar { display: none !important; }
            .print-shell { background: #fff !important; padding: 0 !important; }
            .print-page { box-shadow: none !important; border: 0 !important; border-radius: 0 !important; width: 100% !important; max-width: none !important; margin: 0 !important; }
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen bg-canvas text-ink-900">
    <div class="print-toolbar sticky top-0 z-30 border-b border-line bg-paper/95 backdrop-blur">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <a href="@yield('back', route('dashboard'))" class="btn-ghost btn-sm">
                <x-icon name="arrow-left" class="h-3.5 w-3.5" />@yield('back_label', 'Kembali')
            </a>
            <div class="flex items-center gap-2">
                @yield('toolbar_actions')
                <button type="button" onclick="window.print()" class="btn-primary btn-sm">
                    <x-icon name="printer" class="h-3.5 w-3.5" />Cetak
                </button>
            </div>
        </div>
    </div>
    <div class="print-shell px-4 py-6 sm:px-6">
        <div class="print-page mx-auto w-full max-w-[820px] rounded-2xl border border-line bg-white p-8 shadow-card sm:p-10">
            @yield('content')
        </div>
    </div>
</body>
</html>

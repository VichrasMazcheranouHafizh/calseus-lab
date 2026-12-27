@extends('layouts.app')

@section('title', 'Ubah Template SOP')

@section('content')
    @php
        $initialSteps = old('steps', $template->steps->map(fn ($s) => [
            'id' => $s->id,
            'title' => $s->title,
            'description' => $s->description ?? '',
            'is_required' => $s->is_required,
        ])->values()->all());
        $initialSteps = collect($initialSteps)->map(fn ($s) => [
            'id' => $s['id'] ?? null,
            'title' => $s['title'] ?? '',
            'description' => $s['description'] ?? '',
            'is_required' => filter_var($s['is_required'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ])->values()->all();
    @endphp
    <x-page-header
        eyebrow="Template SOP · {{ $template->service?->name ?? 'Layanan' }}"
        title="Ubah template SOP"
        :subtitle="'Template untuk layanan ' . ($template->service?->name ?? '—') . '. Urutan langkah di bawah menjadi urutan checklist pada pengerjaan baru.'"
        :back="route('sop.index')"
        backLabel="Semua template SOP"
    />

    <form method="POST" action="{{ route('sop.update', $template) }}" x-data="sopEditor(@js($initialSteps))" class="max-w-4xl">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Identitas template</h2>
                <x-badge :tone="$template->is_active ? 'olive' : 'neutral'">{{ $template->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div>
                        <label for="name" class="label">Nama template <span class="text-danger-600">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name', $template->name) }}" required maxlength="120" class="input @error('name') input-invalid @enderror">
                        @error('name')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex items-center sm:pt-6">
                        <label class="flex items-center gap-2 text-sm text-ink-700">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="checkbox" @checked(old('is_active', $template->is_active))> Template aktif
                        </label>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="description" class="label">Deskripsi</label>
                        <textarea id="description" name="description" rows="2" maxlength="2000" class="textarea @error('description') input-invalid @enderror">{{ old('description', $template->description) }}</textarea>
                        @error('description')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="mt-3 rounded-lg bg-canvas px-3.5 py-2.5 text-xs leading-relaxed text-ink-500">
                    Template nonaktif tidak dipakai saat pengerjaan baru dimulai. Checklist yang sudah berjalan tetap tersimpan pada pengerjaan masing-masing.
                </div>
            </div>
        </div>

        <div class="card mt-5">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Langkah SOP</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Maksimal 50 langkah. Langkah wajib harus dicentang operator sebelum layanan dapat diselesaikan.</p>
                </div>
                <button type="button" class="btn-secondary btn-sm" x-on:click="addStep()" x-bind:disabled="steps.length >= 50">
                    <x-icon name="plus" class="h-3.5 w-3.5" />Tambah langkah
                </button>
            </div>
            <div class="card-body space-y-3">
                <template x-if="steps.length === 0">
                    <div class="rounded-xl border border-dashed border-line-strong px-4 py-6 text-center text-sm text-ink-500">
                        Belum ada langkah SOP. Pengerjaan layanan ini tidak akan memiliki checklist wajib.
                    </div>
                </template>
                <template x-for="(step, index) in steps" :key="index">
                    <div class="rounded-xl border border-line bg-canvas/50 p-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-semibold text-ink-700">Langkah <span x-text="index + 1"></span></p>
                            <button type="button" class="btn-icon-danger h-7 w-7" x-on:click="removeStep(index)" title="Hapus langkah" aria-label="Hapus langkah">
                                <x-icon name="trash-2" class="h-3.5 w-3.5" />
                            </button>
                        </div>
                        <input type="hidden" :name="`steps[${index}][id]`" :value="step.id || ''">
                        <div class="mt-2 grid gap-3 sm:grid-cols-[1fr_auto]">
                            <div>
                                <label class="label" :for="`step_title_${index}`">Judul langkah <span class="text-danger-600">*</span></label>
                                <input :id="`step_title_${index}`" :name="`steps[${index}][title]`" x-model="step.title" type="text" required maxlength="180" class="input" placeholder="Mis. Sikat kering seluruh permukaan upper">
                            </div>
                            <label class="flex items-center gap-2 text-sm text-ink-700 sm:pt-6">
                                <input type="hidden" :name="`steps[${index}][is_required]`" value="0">
                                <input type="checkbox" :name="`steps[${index}][is_required]`" value="1" x-model="step.is_required" class="checkbox"> Wajib
                            </label>
                        </div>
                        <div class="mt-2">
                            <label class="label" :for="`step_desc_${index}`">Petunjuk pengerjaan</label>
                            <textarea :id="`step_desc_${index}`" :name="`steps[${index}][description]`" x-model="step.description" rows="2" maxlength="1000" class="textarea" placeholder="Opsional: alat, bahan, atau standar hasil yang diharapkan"></textarea>
                        </div>
                    </div>
                </template>
                @error('steps')<p class="error-text">{{ $message }}</p>@enderror
                @error('steps.*.title')<p class="error-text">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-line px-5 py-4 sm:flex-row sm:justify-end">
                <a href="{{ route('sop.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-icon name="save" class="h-4 w-4" />Simpan template SOP</button>
            </div>
        </div>
    </form>
@endsection

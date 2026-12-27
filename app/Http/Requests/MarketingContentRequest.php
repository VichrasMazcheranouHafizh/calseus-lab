<?php

namespace App\Http\Requests;

use App\Models\MarketingContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarketingContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'channel' => ['required', Rule::in(array_keys(MarketingContent::CHANNELS))],
            'type' => ['required', Rule::in(array_keys(MarketingContent::TYPES))],
            'status' => ['required', Rule::in(array_keys(MarketingContent::STATUSES))],
            'scheduled_for' => ['nullable', 'required_if:status,scheduled', 'date'],
            'content' => ['nullable', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'remove_file' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul konten wajib diisi.',
            'channel.required' => 'Kanal wajib dipilih.',
            'type.required' => 'Jenis konten wajib dipilih.',
            'status.required' => 'Status wajib dipilih.',
            'scheduled_for.required_if' => 'Tanggal tayang wajib diisi untuk konten berstatus Terjadwal.',
        ];
    }
}

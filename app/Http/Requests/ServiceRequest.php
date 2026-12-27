<?php

namespace App\Http\Requests;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code') && is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $service = $this->route('service');

        return [
            'code' => [
                'required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('services', 'code')->ignore($service?->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(array_keys(Service::CATEGORIES))],
            'description' => ['nullable', 'string', 'max:1000'],
            'price_min' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'price_max' => ['nullable', 'numeric', 'min:0', 'max:999999999', 'gte:price_min'],
            'estimated_hours' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'price_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode layanan wajib diisi.',
            'code.regex' => 'Kode layanan hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'code.unique' => 'Kode layanan sudah digunakan.',
            'name.required' => 'Nama layanan wajib diisi.',
            'category.required' => 'Kategori layanan wajib dipilih.',
            'price_min.required' => 'Harga minimum wajib diisi.',
            'price_max.gte' => 'Harga maksimum tidak boleh lebih kecil dari harga minimum.',
        ];
    }
}

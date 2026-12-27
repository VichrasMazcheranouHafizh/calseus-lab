<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ServicePriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'price_min' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'price_max' => ['nullable', 'numeric', 'min:0', 'max:999999999', 'gte:price_min'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan perubahan harga wajib diisi.',
            'price_max.gte' => 'Harga maksimum tidak boleh lebih kecil dari harga minimum.',
        ];
    }
}

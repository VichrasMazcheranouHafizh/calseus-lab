<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'estimated_completion_date' => ['nullable', 'date', 'after_or_equal:today'],
            'customer_notes' => ['nullable', 'string', 'max:1000'],
            'internal_notes' => ['nullable', 'string', 'max:1000'],
            'shoes' => ['required', 'array', 'min:1', 'max:10'],
            'shoes.*.shoe_type' => ['required', 'string', 'max:80'],
            'shoes.*.brand' => ['nullable', 'string', 'max:80'],
            'shoes.*.material' => ['nullable', 'string', 'max:80'],
            'shoes.*.color' => ['nullable', 'string', 'max:50'],
            'shoes.*.size' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'Pilih pelanggan terlebih dahulu.',
            'shoes.required' => 'Tambahkan minimal satu sepatu.',
            'shoes.min' => 'Tambahkan minimal satu sepatu.',
            'shoes.*.shoe_type.required' => 'Jenis sepatu wajib diisi untuk setiap sepatu.',
            'estimated_completion_date.after_or_equal' => 'Estimasi selesai tidak boleh sebelum hari ini.',
        ];
    }
}

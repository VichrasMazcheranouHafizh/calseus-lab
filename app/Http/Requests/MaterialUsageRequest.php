<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MaterialUsageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'material_id.required' => 'Pilih bahan yang digunakan.',
            'quantity.required' => 'Jumlah bahan wajib diisi.',
            'quantity.gt' => 'Jumlah bahan harus lebih dari nol.',
        ];
    }
}

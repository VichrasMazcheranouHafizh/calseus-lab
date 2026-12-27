<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'direction' => ['required', Rule::in(['in', 'out'])],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'reason' => ['required', 'string', 'max:255'],
            'adjustment_date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.gt' => 'Jumlah penyesuaian harus lebih dari nol.',
            'reason.required' => 'Alasan penyesuaian stok wajib diisi.',
            'adjustment_date.required' => 'Tanggal penyesuaian wajib diisi.',
            'adjustment_date.before_or_equal' => 'Tanggal penyesuaian tidak boleh di masa depan.',
        ];
    }
}

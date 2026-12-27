<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApproveOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'approver_name' => ['required', 'string', 'max:120'],
            'approval_notes' => ['nullable', 'string', 'max:1000'],
            'decisions' => ['required', 'array', 'min:1'],
            'decisions.*' => ['required', 'in:approved,rejected'],
        ];
    }

    public function messages(): array
    {
        return [
            'approver_name.required' => 'Nama pemberi persetujuan wajib diisi.',
            'decisions.required' => 'Tetapkan keputusan untuk setiap rekomendasi.',
            'decisions.*.required' => 'Setiap rekomendasi harus diputuskan: setujui atau tolak.',
            'decisions.*.in' => 'Keputusan tidak valid.',
        ];
    }
}

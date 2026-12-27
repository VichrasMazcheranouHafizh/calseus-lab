<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SopTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
            'steps' => ['nullable', 'array', 'max:50'],
            'steps.*.title' => ['required', 'string', 'max:180'],
            'steps.*.description' => ['nullable', 'string', 'max:1000'],
            'steps.*.is_required' => ['nullable', 'boolean'],
            'steps.*.id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama template SOP wajib diisi.',
            'steps.*.title.required' => 'Judul setiap langkah SOP wajib diisi.',
        ];
    }
}

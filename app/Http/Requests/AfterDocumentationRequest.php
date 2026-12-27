<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AfterDocumentationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'after_notes' => ['required', 'string', 'max:3000'],
            'aftercare_instructions' => ['required', 'string', 'max:3000'],
        ];
    }

    public function messages(): array
    {
        return [
            'after_notes.required' => 'Catatan hasil setelah pengerjaan wajib diisi.',
            'aftercare_instructions.required' => 'Instruksi perawatan wajib diisi.',
        ];
    }
}

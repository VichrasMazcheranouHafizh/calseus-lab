<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WorkLogManualRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'started_at' => ['required', 'date'],
            'ended_at' => ['required', 'date', 'after:started_at'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'started_at.required' => 'Waktu mulai wajib diisi.',
            'ended_at.required' => 'Waktu selesai wajib diisi.',
            'ended_at.after' => 'Waktu selesai harus setelah waktu mulai.',
        ];
    }
}

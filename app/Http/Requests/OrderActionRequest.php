<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrderActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return match ($this->route()?->getActionMethod()) {
            'cancel' => [
                'cancellation_reason' => ['required', 'string', 'max:1000'],
            ],
            'updateSchedule' => [
                'estimated_completion_date' => ['nullable', 'date'],
                'customer_notes' => ['nullable', 'string', 'max:1000'],
                'internal_notes' => ['nullable', 'string', 'max:1000'],
            ],
            default => [],
        };
    }

    public function messages(): array
    {
        return [
            'cancellation_reason.required' => 'Alasan pembatalan wajib diisi.',
        ];
    }
}

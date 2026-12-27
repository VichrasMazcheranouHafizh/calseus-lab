<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingsUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:120'],
            'store_tagline' => ['nullable', 'string', 'max:150'],
            'store_phone' => ['nullable', 'string', 'max:30'],
            'store_address' => ['nullable', 'string', 'max:500'],
            'service_area' => ['nullable', 'string', 'max:255'],
            'appointment_location' => ['nullable', 'string', 'max:1000'],
            'payment_instructions' => ['nullable', 'string', 'max:2000'],
            'appointment_days' => ['required', 'string', 'max:20', 'regex:/^[0-6](,[0-6])*$/'],
            'appointment_hours' => ['required', 'string', 'max:100', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d(?:,(?:[01]\d|2[0-3]):[0-5]\d)*$/'],
            'appointment_capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'store_instagram' => ['nullable', 'string', 'max:80'],
            'invoice_footer' => ['nullable', 'string', 'max:255'],
            'owner_hourly_rate' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'baseline_weekly_shoes' => ['required', 'numeric', 'min:0', 'max:10000'],
            'target_weekly_shoes' => ['required', 'numeric', 'min:1', 'max:10000'],
            'baseline_weekly_revenue' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'target_weekly_revenue' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'store_name.required' => 'Nama usaha wajib diisi.',
            'owner_hourly_rate.required' => 'Tarif tenaga kerja pemilik wajib diisi.',
            'target_weekly_shoes.required' => 'Target pasang per minggu wajib diisi.',
            'target_weekly_shoes.min' => 'Target pasang per minggu minimal 1.',
        ];
    }
}

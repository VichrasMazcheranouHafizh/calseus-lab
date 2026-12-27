<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isCustomer() === true;
    }

    public function rules(): array
    {
        return [
            'scheduled_at' => ['required', 'date_format:Y-m-d H:i:s', 'after:now'],
            'appointment_type' => ['required', 'in:dropoff,pickup,meeting_point'],
            'area' => ['nullable', 'required_if:appointment_type,pickup', 'string', 'max:120'],
            'address' => ['nullable', 'required_if:appointment_type,pickup', 'string', 'max:2000'],
            'location_notes' => ['nullable', 'string', 'max:500'],
            'customer_notes' => ['nullable', 'string', 'max:2000'],
            'inspection_requested' => ['nullable', 'boolean'],
            'shoes' => ['required', 'array', 'min:1', 'max:5'],
            'shoes.*.shoe_type' => ['required', 'string', 'max:80'],
            'shoes.*.brand' => ['nullable', 'string', 'max:80'],
            'shoes.*.model' => ['nullable', 'string', 'max:100'],
            'shoes.*.color' => ['nullable', 'string', 'max:50'],
            'shoes.*.material' => ['nullable', 'string', 'max:80'],
            'shoes.*.condition_notes' => ['nullable', 'string', 'max:2000'],
            'shoes.*.service_unknown' => ['nullable', 'boolean'],
            'shoes.*.service_ids' => ['nullable', 'array', 'max:10'],
            'shoes.*.service_ids.*' => ['integer', 'distinct', 'exists:services,id'],
            'shoes.*.photos' => ['nullable', 'array', 'max:5'],
            'shoes.*.photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'scheduled_at.after' => 'Pilih jadwal yang masih akan datang.',
            'shoes.min' => 'Tambahkan setidaknya satu pasang sepatu.',
            'shoes.*.shoe_type.required' => 'Jenis sepatu wajib diisi untuk setiap pasang.',
            'shoes.*.photos.*.max' => 'Setiap foto maksimal berukuran 5 MB.',
            'shoes.*.photos.*.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
        ];
    }
}

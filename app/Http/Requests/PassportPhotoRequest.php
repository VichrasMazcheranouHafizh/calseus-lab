<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PassportPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:before,after'],
            'photos' => ['required', 'array', 'min:1', 'max:6'],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'photos.required' => 'Pilih minimal satu foto.',
            'photos.max' => 'Maksimal 6 foto per unggahan.',
            'photos.*.image' => 'Berkas harus berupa gambar.',
            'photos.*.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ];
    }
}

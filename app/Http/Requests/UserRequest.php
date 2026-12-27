<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'role_id' => ['required', 'integer', Rule::in(Role::query()->pluck('id')->all())],
            'customer_id' => ['nullable', 'required_if:role_id,'.Role::query()->where('slug', Role::CUSTOMER)->value('id'), 'integer', Rule::exists('customers', 'id'), Rule::unique('users', 'customer_id')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
            'password' => [
                $user ? 'nullable' : 'required',
                'confirmed',
                Password::min(10)->letters()->numbers(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan pengguna lain.',
            'role_id.required' => 'Peran pengguna wajib dipilih.',
            'password.required' => 'Kata sandi wajib diisi untuk pengguna baru.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}

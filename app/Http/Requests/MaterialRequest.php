<?php

namespace App\Http\Requests;

use App\Models\Material;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(array_keys(Material::CATEGORIES))],
            'unit' => ['required', 'string', 'max:30'],
            'min_stock' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->isMethod('post')) {
            $rules['initial_stock'] = ['nullable', 'numeric', 'min:0', 'max:999999'];
            $rules['initial_unit_cost'] = ['nullable', 'numeric', 'min:0', 'max:999999999'];
            $rules['opening_date'] = ['nullable', 'date', 'before_or_equal:today'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama bahan wajib diisi.',
            'category.required' => 'Kategori bahan wajib dipilih.',
            'unit.required' => 'Satuan wajib diisi (contoh: ml, pcs, lembar).',
        ];
    }
}

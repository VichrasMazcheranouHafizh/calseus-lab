<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $grades = ['baik', 'ringan', 'sedang', 'berat'];

        return [
            'upper_condition' => ['required', Rule::in($grades)],
            'midsole_condition' => ['required', Rule::in($grades)],
            'outsole_condition' => ['required', Rule::in($grades)],
            'stitching_condition' => ['required', Rule::in($grades)],
            'glue_condition' => ['required', Rule::in($grades)],
            'other_damage_condition' => ['required', Rule::in($grades)],
            'condition_grade' => ['required', Rule::in($grades)],
            'damage_description' => ['nullable', 'string', 'max:2000'],
            'inspector_notes' => ['nullable', 'string', 'max:2000'],
            'recommendation_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Semua bagian kondisi wajib dinilai.',
            '*.in' => 'Nilai kondisi tidak valid.',
        ];
    }
}

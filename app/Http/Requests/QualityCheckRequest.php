<?php

namespace App\Http\Requests;

use App\Models\QualityCheck;
use Illuminate\Foundation\Http\FormRequest;

class QualityCheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = ['notes' => ['nullable', 'string', 'max:2000']];
        foreach (array_keys(QualityCheck::CHECK_FIELDS) as $field) {
            $rules[$field] = ['nullable', 'boolean'];
        }

        return $rules;
    }
}

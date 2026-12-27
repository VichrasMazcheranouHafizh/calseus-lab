<?php

namespace App\Http\Requests;

class AdditionalServiceRequest extends RecommendationRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'recommendation_reason' => ['required', 'string', 'max:500'],
        ]);
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'recommendation_reason.required' => 'Alasan layanan tambahan wajib diisi.',
        ]);
    }
}

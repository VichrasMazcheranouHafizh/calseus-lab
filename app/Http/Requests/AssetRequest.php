<?php

namespace App\Http\Requests;

use App\Models\Asset;
use App\Models\Expense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(array_keys(Asset::CATEGORIES))],
            'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'purchase_cost' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'residual_value' => ['nullable', 'numeric', 'min:0', 'lt:purchase_cost'],
            'useful_life_months' => ['required', 'integer', 'min:1', 'max:600'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->isMethod('post')) {
            $rules['funded_from_cash'] = ['nullable', 'boolean'];
            $rules['payment_method'] = ['nullable', 'required_if:funded_from_cash,1', Rule::in(array_keys(Expense::PAYMENT_METHODS))];
            $rules['reference_number'] = ['nullable', 'string', 'max:80'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama aset wajib diisi.',
            'purchase_date.before_or_equal' => 'Tanggal perolehan tidak boleh di masa depan.',
            'purchase_cost.gt' => 'Harga perolehan harus lebih dari nol.',
            'residual_value.lt' => 'Nilai residu harus lebih kecil dari harga perolehan.',
            'useful_life_months.required' => 'Umur manfaat (bulan) wajib diisi.',
            'payment_method.required_if' => 'Metode pembayaran wajib dipilih bila aset dibeli dari kas.',
        ];
    }
}

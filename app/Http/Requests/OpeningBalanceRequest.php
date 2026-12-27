<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OpeningBalanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'opening_cash_balance' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'opening_liabilities' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'opening_equity' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'opening_balance_date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'opening_cash_balance.required' => 'Saldo kas awal wajib diisi.',
            'opening_liabilities.required' => 'Kewajiban awal wajib diisi (isi 0 bila tidak ada).',
            'opening_equity.required' => 'Ekuitas awal wajib diisi.',
            'opening_balance_date.required' => 'Tanggal saldo awal wajib diisi.',
            'opening_balance_date.before_or_equal' => 'Tanggal saldo awal tidak boleh di masa depan.',
        ];
    }
}

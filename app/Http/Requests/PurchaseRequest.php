<?php

namespace App\Http\Requests;

use App\Models\Expense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'unit_cost' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'payment_method' => ['required', Rule::in(array_keys(Expense::PAYMENT_METHODS))],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'reference_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.required' => 'Jumlah pembelian wajib diisi.',
            'quantity.gt' => 'Jumlah pembelian harus lebih dari nol.',
            'unit_cost.required' => 'Harga satuan wajib diisi.',
            'purchase_date.required' => 'Tanggal pembelian wajib diisi.',
        ];
    }
}

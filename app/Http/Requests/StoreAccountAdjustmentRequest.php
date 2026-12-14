<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAccountAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'current_balance' => ['required', 'integer'],
            'actual_balance' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'reason' => ['required', 'string', 'max:255'],
            'transaction_date' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }

    public function attributes(): array
    {
        return [
            'actual_balance' => 'saldo sebenarnya',
            'reason' => 'alasan',
            'transaction_date' => 'tanggal',
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan penyesuaian wajib diisi.',
            'actual_balance.min' => 'Saldo sebenarnya tidak boleh negatif.',
            'actual_balance.integer' => 'Saldo sebenarnya harus berupa angka bulat.',
        ];
    }
}
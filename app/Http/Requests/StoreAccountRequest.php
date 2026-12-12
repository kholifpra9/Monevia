<?php

namespace App\Http\Requests;

use App\Enums\AccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('accounts', 'name')->where('user_id', $this->user()->id),
            ],
            'account_type' => ['required', Rule::enum(AccountType::class)],
            'provider_name' => ['nullable', 'string', 'max:100'],
            'initial_balance' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'is_primary' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama akun wajib diisi.',
            'name.unique' => 'Anda sudah memiliki akun dengan nama ini.',
            'account_type.required' => 'Jenis akun wajib dipilih.',
            'initial_balance.integer' => 'Saldo awal harus berupa angka bulat.',
            'initial_balance.min' => 'Saldo awal tidak boleh negatif.',
        ];
    }
}
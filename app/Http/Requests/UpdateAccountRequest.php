<?php

namespace App\Http\Requests;

use App\Enums\AccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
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
                Rule::unique('accounts', 'name')->where('user_id', $this->user()->id)->ignore($this->route('account')),
            ],
            'account_type' => ['required', Rule::enum(AccountType::class)],
            'provider_name' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Anda sudah memiliki akun dengan nama ini.'];
    }
}
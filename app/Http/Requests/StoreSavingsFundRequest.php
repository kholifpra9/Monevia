<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSavingsFundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('savings_funds', 'name')->where('user_id', $userId),
            ],
            'target_amount' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'monthly_contribution_target' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'notes' => ['nullable', 'string', 'max:500'],
            'initial_amount' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'initial_account_id' => [
                Rule::requiredIf(fn () => (int) $this->input('initial_amount') > 0),
                'nullable', 'uuid',
                Rule::exists('accounts', 'id')->where(fn ($q) => $q->where('user_id', $userId)->where('status', 'active')),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama dana',
            'initial_account_id' => 'rekening',
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Anda sudah memiliki dana dengan nama ini.',
            'initial_account_id.required' => 'Pilih rekening untuk dana awal.',
        ];
    }
}
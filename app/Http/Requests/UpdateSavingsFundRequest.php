<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSavingsFundRequest extends FormRequest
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
                Rule::unique('savings_funds', 'name')->where('user_id', $this->user()->id)->ignore($this->route('fund')),
            ],
            'target_amount' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'monthly_contribution_target' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Anda sudah memiliki dana dengan nama ini.'];
    }
}
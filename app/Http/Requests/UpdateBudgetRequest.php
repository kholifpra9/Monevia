<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'apply_to' => ['required', Rule::in(['current', 'next'])],
            'items' => ['present', 'array'],
            'items.*.category_id' => [
                'bail', 'required', 'uuid', 'distinct',
                Rule::exists('categories', 'id')->where(fn ($q) => $q
                    ->where('user_id', $userId)
                    ->where('category_type', 'expense')
                    ->where('is_active', true)),
            ],
            'items.*.amount' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.*.category_id.exists' => 'Kategori anggaran tidak valid.',
            'items.*.amount.integer' => 'Nominal harus berupa angka bulat.',
            'items.*.amount.min' => 'Nominal tidak boleh negatif.',
        ];
    }
}
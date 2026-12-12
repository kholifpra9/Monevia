<?php

namespace App\Http\Requests;

use App\Enums\CycleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFinancialCycleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'cycle_type' => ['required', Rule::enum(CycleType::class)],
            'anchor_day' => [
                Rule::requiredIf($this->input('cycle_type') !== CycleType::CalendarMonthly->value),
                'nullable', 'integer', 'between:1,31',
            ],
            'effective_from' => ['required', 'date'],
            'cycle_label' => ['nullable', 'string', 'max:50'],
            'confirm' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'anchor_day.required' => 'Tanggal mulai periode wajib diisi.',
            'anchor_day.between' => 'Tanggal harus antara 1 dan 31.',
            'effective_from.required' => 'Tanggal berlaku wajib diisi.',
        ];
    }
}
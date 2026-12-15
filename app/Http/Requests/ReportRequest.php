<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'range' => ['nullable', Rule::in(['period', 'previous_period', 'month', 'last_month', 'custom'])],
            'from' => ['nullable', 'required_if:range,custom', 'date'],
            'to' => [
                'nullable', 'required_if:range,custom', 'date',
                Rule::when($this->filled('from'), ['after_or_equal:from']),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['from' => 'tanggal awal', 'to' => 'tanggal akhir'];
    }

    public function messages(): array
    {
        return ['to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.'];
    }
}

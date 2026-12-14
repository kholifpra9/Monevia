<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'direction' => ['required', Rule::in(['lending', 'borrowing'])],
            'contact_name' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'account_id' => [
                'bail', 'required', 'uuid',
                Rule::exists('accounts', 'id')->where(fn ($q) => $q->where('user_id', $this->user()->id)->where('status', 'active')),
            ],
            'loan_date' => ['required', 'date', 'before_or_equal:today'],
            'due_date' => ['nullable', 'date', 'after_or_equal:loan_date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'contact_name' => 'nama',
            'amount' => 'nominal',
            'account_id' => 'rekening',
            'loan_date' => 'tanggal pinjaman',
            'due_date' => 'jatuh tempo',
        ];
    }

    public function messages(): array
    {
        return [
            'due_date.after_or_equal' => 'Jatuh tempo tidak boleh sebelum tanggal pinjaman.',
            'loan_date.before_or_equal' => 'Tanggal pinjaman tidak boleh melewati hari ini.',
        ];
    }
}
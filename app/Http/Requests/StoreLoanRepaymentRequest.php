<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLoanRepaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        abort_unless(
            $user && $user->loans()
                ->whereKey($this->route('loan'))
                ->exists(),
            404
        );

        return true;
    }

    public function rules(): array
    {
        return [
            'account_id' => [
                'bail', 'required', 'uuid',
                Rule::exists('accounts', 'id')->where(fn ($q) => $q->where('user_id', $this->user()->id)->where('status', 'active')),
            ],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'transaction_date' => ['nullable', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['account_id' => 'rekening', 'amount' => 'nominal', 'transaction_date' => 'tanggal'];
    }
}
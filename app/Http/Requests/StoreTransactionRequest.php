<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        $account = fn () => Rule::exists('accounts', 'id')
            ->where(fn ($q) => $q->where('user_id', $userId)->where('status', 'active'));

        $category = fn (string $type) => Rule::exists('categories', 'id')
            ->where(fn ($q) => $q
                ->where('user_id', $userId)
                ->where('category_type', $type)
                ->where('is_active', true));

        $common = [
            'type' => ['required', Rule::in(['income', 'expense', 'transfer'])],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:500'],
            'counterparty_name' => ['nullable', 'string', 'max:100'],
        ];

        $fundRules = [
            'protected_fund_id' => ['nullable', 'uuid', Rule::exists('savings_funds', 'id')->where('user_id', $userId)],
            'protected_amount' => ['nullable', 'integer', 'min:1', 'lte:amount'],
        ];

        $specific = match ($this->input('type')) {
            'income' => [
                'to_account_id' => ['bail', 'required', 'uuid', $account()],
                'category_id' => ['bail', 'required', 'uuid', $category('income')],
            ],
            'expense' => [
                'from_account_id' => ['bail', 'required', 'uuid', $account()],
                'category_id' => ['bail', 'required', 'uuid', $category('expense')],
            ] + $fundRules,
            'transfer' => [
                'from_account_id' => ['bail', 'required', 'uuid', $account()],
                'to_account_id' => ['bail', 'required', 'uuid', 'different:from_account_id', $account()],
            ] + $fundRules,
            default => [],
        };

        return $common + $specific;
    }

    public function attributes(): array
    {
        return [
            'amount' => 'nominal',
            'transaction_date' => 'tanggal',
            'from_account_id' => 'rekening asal',
            'to_account_id' => 'rekening tujuan',
            'category_id' => 'kategori',
        ];
    }

    public function messages(): array
    {
        return [
            'transaction_date.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'to_account_id.different' => 'Rekening asal dan tujuan tidak boleh sama.',
            '*.exists' => ':attribute tidak valid.',
        ];
    }
}
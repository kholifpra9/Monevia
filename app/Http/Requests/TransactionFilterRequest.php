<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'range' => ['nullable', Rule::in(['all', 'today', 'week', 'period', 'previous_period', 'custom'])],
            'from' => ['nullable', 'required_if:range,custom', 'date'],
            'to' => [
                'nullable', 'required_if:range,custom', 'date',
                Rule::when($this->filled('from'), ['after_or_equal:from']),
            ],
            'type' => ['nullable', Rule::enum(TransactionType::class)],
            'account_id' => ['nullable', 'uuid', Rule::exists('accounts', 'id')->where('user_id', $userId)],
            'category_id' => ['nullable', 'uuid', Rule::exists('categories', 'id')->where('user_id', $userId)],
            'min_amount' => ['nullable', 'integer', 'min:0'],
            'max_amount' => [
                'nullable', 'integer', 'min:0',
                // gte tanpa pembanding akan selalu gagal, jadi hanya dipasang bila min_amount diisi
                Rule::when($this->filled('min_amount'), ['gte:min_amount']),
            ],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'from' => 'tanggal awal',
            'to' => 'tanggal akhir',
            'account_id' => 'rekening',
            'category_id' => 'kategori',
            'min_amount' => 'nominal minimum',
            'max_amount' => 'nominal maksimum',
        ];
    }

    public function messages(): array
    {
        return [
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'max_amount.gte' => 'Nominal maksimum tidak boleh lebih kecil dari minimum.',
        ];
    }
}
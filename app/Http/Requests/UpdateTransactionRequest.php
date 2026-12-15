<?php

namespace App\Http\Requests;

class UpdateTransactionRequest extends StoreTransactionRequest
{
    protected function prepareForValidation(): void
    {
        // 404 bila transaksi bukan milik user; jenis tidak bisa diganti lewat edit
        $original = $this->user()->transactions()->findOrFail($this->route('transaction'));

        $this->merge(['type' => $original->transaction_type->value]);
    }
}
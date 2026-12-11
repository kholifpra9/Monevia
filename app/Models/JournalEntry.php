<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalEntry extends Model
{
    use HasUuids;

    const UPDATED_AT = null;

    protected $fillable = ['transaction_id', 'ledger_account_id', 'debit_amount', 'credit_amount', 'description'];

    protected function casts(): array
    {
        return [
            'debit_amount' => 'integer',
            'credit_amount' => 'integer',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }
}
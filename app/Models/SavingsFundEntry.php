<?php

namespace App\Models;

use App\Enums\SavingsEntryType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingsFundEntry extends Model
{
    use HasUuids;

    const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'fund_id', 'account_id', 'entry_type', 'amount',
        'linked_transaction_id', 'transaction_date', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'entry_type' => SavingsEntryType::class,
            'amount' => 'integer',
            'transaction_date' => 'date',
        ];
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(SavingsFund::class, 'fund_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function linkedTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'linked_transaction_id');
    }
}
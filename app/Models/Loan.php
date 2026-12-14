<?php

namespace App\Models;

use App\Enums\LoanDirection;
use App\Enums\LoanStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id', 'ledger_account_id', 'direction', 'contact_name',
        'original_amount', 'loan_date', 'due_date', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'direction' => LoanDirection::class,
            'status' => LoanStatus::class,
            'original_amount' => 'integer',
            'loan_date' => 'date',
            'due_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
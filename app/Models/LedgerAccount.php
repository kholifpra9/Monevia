<?php

namespace App\Models;

use App\Enums\LedgerAccountClass;
use App\Enums\NormalBalance;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LedgerAccount extends Model
{
    use HasUuids;

    const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'name', 'account_class', 'normal_balance',
        'related_entity_type', 'related_entity_id', 'is_system',
    ];

    protected function casts(): array
    {
        return [
            'account_class' => LedgerAccountClass::class,
            'normal_balance' => NormalBalance::class,
            'is_system' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }
}
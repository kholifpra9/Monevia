<?php

namespace App\Models;

use App\Enums\SavingsFundStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SavingsFund extends Model
{
    use HasUuids;

    const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'name', 'target_amount', 'monthly_contribution_target', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'target_amount' => 'integer',
            'monthly_contribution_target' => 'integer',
            'status' => SavingsFundStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(SavingsFundEntry::class, 'fund_id');
    }
}
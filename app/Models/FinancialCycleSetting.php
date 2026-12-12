<?php

namespace App\Models;

use App\Enums\CycleType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialCycleSetting extends Model
{
    use HasUuids;

    const UPDATED_AT = null;
    
    public const EPOCH = '1970-01-01';

    protected $fillable = [
        'user_id', 'cycle_type', 'anchor_day', 'effective_from', 'timezone', 'cycle_label',
    ];

    protected function casts(): array
    {
        return [
            'cycle_type' => CycleType::class,
            'anchor_day' => 'integer',
            'effective_from' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function periods(): HasMany
    {
        return $this->hasMany(FinancialPeriod::class, 'cycle_setting_id');
    }
}
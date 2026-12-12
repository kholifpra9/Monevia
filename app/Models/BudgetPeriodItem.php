<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetPeriodItem extends Model
{
    use HasUuids;

    const UPDATED_AT = null;

    protected $fillable = ['budget_period_id', 'category_id', 'budget_amount_snapshot'];

    protected function casts(): array
    {
        return ['budget_amount_snapshot' => 'integer'];
    }

    public function budgetPeriod(): BelongsTo
    {
        return $this->belongsTo(BudgetPeriod::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
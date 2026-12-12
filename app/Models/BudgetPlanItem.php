<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetPlanItem extends Model
{
    use HasUuids;

    const UPDATED_AT = null;

    protected $fillable = ['budget_plan_id', 'category_id', 'budget_amount'];

    protected function casts(): array
    {
        return ['budget_amount' => 'integer'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(BudgetPlan::class, 'budget_plan_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
<?php

namespace App\Domain\Finance\Categories\Actions;

use App\Models\BudgetPlan;
use App\Models\BudgetPlanItem;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SetCategoryActiveAction
{
    public function execute(User $user, Category $category, bool $active): Category
    {
        return DB::transaction(function () use ($user, $category, $active) {
            $category = Category::query()->where('user_id', $user->id)->whereKey($category->id)->lockForUpdate()->firstOrFail();
            $category->update(['is_active' => $active]);

            if (! $active) {
                // Lepas dari rencana anggaran; snapshot periode yang sudah berjalan tidak diubah
                $plan = BudgetPlan::where('user_id', $user->id)->where('is_active', true)->first();

                if ($plan) {
                    BudgetPlanItem::where('budget_plan_id', $plan->id)->where('category_id', $category->id)->delete();
                }
            }

            return $category;
        });
    }
}
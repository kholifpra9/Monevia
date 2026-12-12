<?php

namespace App\Domain\Finance\Budgets\Actions;

use App\Domain\Finance\Budgets\Services\BudgetSnapshotService;
use App\Domain\Finance\Categories\Actions\CreateCategoryAction;
use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Enums\CategoryType;
use App\Models\BudgetPeriodItem;
use App\Models\BudgetPlanItem;
use App\Models\Category;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AddBudgetCategoryAction
{
    public function __construct(
        private readonly CreateCategoryAction $createCategory,
        private readonly FinancialPeriodService $periods,
        private readonly BudgetSnapshotService $snapshots,
    ) {}

    /** @param  'current'|'next'  $applyTo */
    public function execute(User $user, string $name, int $amount, string $applyTo): Category
    {
        return DB::transaction(function () use ($user, $name, $amount, $applyTo) {
            $category = $this->createCategory->execute($user, CategoryType::Expense, $name);
            $plan = $this->snapshots->ensurePlan($user);

            if ($amount <= 0) {
                // Hanya membuat kategori. Sisa budget lama dari kategori yang diaktifkan kembali dibuang.
                BudgetPlanItem::where('budget_plan_id', $plan->id)->where('category_id', $category->id)->delete();

                return $category;
            }

            // Bekukan dulu rencana lama untuk periode berjalan, baru tambahkan item baru
            $current = $this->periods->resolve($user, CarbonImmutable::today());
            $snapshot = $this->snapshots->ensureFor($user, $current);

            BudgetPlanItem::updateOrCreate(
                ['budget_plan_id' => $plan->id, 'category_id' => $category->id],
                ['budget_amount' => $amount],
            );

            if ($applyTo === 'current') {
                BudgetPeriodItem::updateOrCreate(
                    ['budget_period_id' => $snapshot->id, 'category_id' => $category->id],
                    ['budget_amount_snapshot' => $amount],
                );
            }

            return $category;
        });
    }
}
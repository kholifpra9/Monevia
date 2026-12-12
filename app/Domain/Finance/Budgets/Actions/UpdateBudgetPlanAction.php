<?php

namespace App\Domain\Finance\Budgets\Actions;

use App\Domain\Finance\Budgets\Exceptions\InvalidBudgetException;
use App\Domain\Finance\Budgets\Services\BudgetSnapshotService;
use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Enums\CategoryType;
use App\Models\BudgetPeriodItem;
use App\Models\BudgetPlan;
use App\Models\BudgetPlanItem;
use App\Models\Category;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class UpdateBudgetPlanAction
{
    public function __construct(
        private readonly FinancialPeriodService $periods,
        private readonly BudgetSnapshotService $snapshots,
    ) {}

    /**
     * Mengganti seluruh isi rencana. Nominal kosong atau 0 berarti kategori itu tidak dianggarkan.
     *
     * @param  list<array{category_id: string, amount: int|string|null}>  $items
     * @param  'current'|'next'  $applyTo
     */
    public function execute(User $user, array $items, string $applyTo): BudgetPlan
    {
        $amounts = collect($items)
            ->mapWithKeys(fn (array $i) => [$i['category_id'] => (int) ($i['amount'] ?? 0)])
            ->filter(fn (int $amount) => $amount > 0);

        $this->assertValidCategories($user, $amounts->keys()->all());

        return DB::transaction(function () use ($user, $amounts, $applyTo) {
            $current = $this->periods->resolve($user, CarbonImmutable::today());

            // Bekukan dulu rencana lama untuk periode berjalan, supaya "mulai periode berikutnya" tidak mengubahnya
            $snapshot = $this->snapshots->ensureFor($user, $current);
            $plan = $this->snapshots->ensurePlan($user);

            BudgetPlanItem::where('budget_plan_id', $plan->id)->delete();

            foreach ($amounts as $categoryId => $amount) {
                BudgetPlanItem::create([
                    'budget_plan_id' => $plan->id,
                    'category_id' => $categoryId,
                    'budget_amount' => $amount,
                ]);
            }

            if ($applyTo === 'current') {
                BudgetPeriodItem::where('budget_period_id', $snapshot->id)->delete();

                foreach ($amounts as $categoryId => $amount) {
                    BudgetPeriodItem::create([
                        'budget_period_id' => $snapshot->id,
                        'category_id' => $categoryId,
                        'budget_amount_snapshot' => $amount,
                    ]);
                }
            }

            return $plan;
        });
    }

    /** @param  list<string>  $categoryIds */
    private function assertValidCategories(User $user, array $categoryIds): void
    {
        if ($categoryIds === []) {
            return;
        }

        $valid = Category::query()
            ->where('user_id', $user->id)
            ->where('category_type', CategoryType::Expense)
            ->where('is_active', true)
            ->whereIn('id', $categoryIds)
            ->count();

        if ($valid !== count($categoryIds)) {
            throw new InvalidBudgetException('Anggaran hanya bisa dibuat untuk kategori pengeluaran aktif milik Anda.');
        }
    }
}
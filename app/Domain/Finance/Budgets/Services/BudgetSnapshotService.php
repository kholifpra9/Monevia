<?php

namespace App\Domain\Finance\Budgets\Services;

use App\Models\BudgetPeriod;
use App\Models\BudgetPeriodItem;
use App\Models\BudgetPlan;
use App\Models\FinancialPeriod;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BudgetSnapshotService
{
    public function ensurePlan(User $user): BudgetPlan
    {
        return BudgetPlan::firstOrCreate(
            ['user_id' => $user->id, 'is_active' => true],
            ['name' => 'Anggaran Bulanan'],
        );
    }

    public function find(FinancialPeriod $period): ?BudgetPeriod
    {
        return BudgetPeriod::where('financial_period_id', $period->id)->first();
    }

    /** Membekukan rencana saat ini menjadi snapshot periode tersebut (jika belum ada). Pakai hanya untuk periode berjalan. */
    public function ensureFor(User $user, FinancialPeriod $period): BudgetPeriod
    {
        $existing = $this->find($period);

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($user, $period) {
            $plan = $this->ensurePlan($user);

            $snapshot = BudgetPeriod::create([
                'financial_period_id' => $period->id,
                'budget_plan_id' => $plan->id,
                'status' => 'active',
            ]);

            $items = $plan->items()
                ->whereHas('category', fn ($q) => $q->where('is_active', true))
                ->get();

            foreach ($items as $item) {
                BudgetPeriodItem::create([
                    'budget_period_id' => $snapshot->id,
                    'category_id' => $item->category_id,
                    'budget_amount_snapshot' => $item->budget_amount,
                ]);
            }

            return $snapshot;
        });
    }
}
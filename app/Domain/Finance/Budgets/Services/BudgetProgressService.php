<?php

namespace App\Domain\Finance\Budgets\Services;

use App\Models\BudgetPeriod;
use App\Models\BudgetPeriodItem;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\User;

class BudgetProgressService
{
    /**
     * @return array{
     *     has_budget: bool,
     *     items: list<array{category_id: string, category_name: string, budget: int, used: int, remaining: int, overbudget: int, progress: int}>,
     *     totals: array{budget: int, used: int, remaining: int},
     * }
     */
    public function forPeriod(User $user, FinancialPeriod $period): array
    {
        $snapshot = BudgetPeriod::query()
            ->where('financial_period_id', $period->id)
            ->with('items.category:id,name,display_order')
            ->first();

        $snapshotItems = $snapshot?->items ?? collect();

        if ($snapshotItems->isEmpty()) {
            return [
                'has_budget' => false,
                'items' => [],
                'totals' => ['budget' => 0, 'used' => 0, 'remaining' => 0],
            ];
        }

        $spent = $this->spentByCategory($user, $period, $snapshotItems->pluck('category_id')->all());

        $items = $snapshotItems
            ->sortBy(fn (BudgetPeriodItem $i) => $i->category->display_order)
            ->map(function (BudgetPeriodItem $i) use ($spent) {
                $budget = $i->budget_amount_snapshot;
                $used = $spent[$i->category_id] ?? 0;

                return [
                    'category_id' => $i->category_id,
                    'category_name' => $i->category->name,
                    'budget' => $budget,
                    'used' => $used,
                    'remaining' => $budget - $used,
                    'overbudget' => max(0, $used - $budget),
                    'progress' => $this->percent($used, $budget),
                ];
            })
            ->values();

        $budget = (int) $items->sum('budget');
        $used = (int) $items->sum('used');

        return [
            'has_budget' => true,
            'items' => $items->all(),
            'totals' => ['budget' => $budget, 'used' => $used, 'remaining' => $budget - $used],
        ];
    }

    /**
     * Pengeluaran per kategori dari ledger, berdasarkan periode transaksi.
     * Hanya transaksi yang punya jurnal (diposting) yang terhitung; reversal meniadakan aslinya.
     * Transfer dan pinjaman tidak menyentuh ledger kategori, jadi otomatis tidak ikut.
     *
     * @param  list<string>  $categoryIds
     * @return array<string, int>
     */
    private function spentByCategory(User $user, FinancialPeriod $period, array $categoryIds): array
    {
        return JournalEntry::query()
            ->join('transactions', 'transactions.id', '=', 'journal_entries.transaction_id')
            ->join('categories', 'categories.ledger_account_id', '=', 'journal_entries.ledger_account_id')
            ->where('transactions.user_id', $user->id)
            ->where('transactions.financial_period_id', $period->id)
            ->whereIn('categories.id', $categoryIds)
            ->groupBy('categories.id')
            ->selectRaw('categories.id AS category_id, COALESCE(SUM(journal_entries.debit_amount), 0) - COALESCE(SUM(journal_entries.credit_amount), 0) AS spent')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->category_id => (int) $row->spent])
            ->all();
    }

    /** Hanya untuk tampilan. Nominal tetap integer. */
    private function percent(int $used, int $budget): int
    {
        return $budget > 0 ? max(0, (int) round($used / $budget * 100)) : 0;
    }
}
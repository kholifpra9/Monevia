<?php

namespace App\Domain\Finance\Reports\Services;

use App\Domain\Finance\Budgets\Services\BudgetProgressService;
use App\Domain\Finance\Budgets\Services\BudgetSnapshotService;
use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Domain\Finance\Reports\Data\ReportRange;
use App\Models\User;

class ReportService
{
    public function __construct(
        private readonly PositionService $position,
        private readonly CashFlowService $cashFlow,
        private readonly LoanReportService $loans,
        private readonly SavingsReportService $savings,
        private readonly FinancialPeriodService $periods,
        private readonly BudgetSnapshotService $snapshots,
        private readonly BudgetProgressService $budgetProgress,
    ) {}

    /** @return array<string, mixed> */
    public function build(User $user, ReportRange $range): array
    {
        $totals = $this->cashFlow->totals($user, $range->start, $range->end);

        return [
            'overview' => [
                'income' => $totals['income'],
                'expense' => $totals['expense'],
                'net_cash_flow' => $totals['income'] - $totals['expense'],
                'adjustment' => $totals['adjustment'],
                'position' => $this->position->asOf($user, $range->end),
            ],
            'reconciliation' => $this->position->reconciliation($user, $range->start, $range->end),
            'categories' => $this->cashFlow->byCategory($user, $range->start, $range->end),
            'accounts' => $this->position->accountBalances($user, $range->start, $range->end),
            'trend' => $this->cashFlow->trend($user, $this->periods->recentRanges($user, 6)),
            'budget' => $this->budget($user, $range),
            'loans' => $this->loans->forRange($user, $range->start, $range->end),
            'savings' => $this->savings->forRange($user, $range->start, $range->end),
        ];
    }

    /** Anggaran hanya bermakna untuk rentang yang sama dengan satu periode keuangan. */
    private function budget(User $user, ReportRange $range): ?array
    {
        if (! $range->aligned) {
            return null;
        }

        $period = $this->periods->resolve($user, $range->start);

        if ($range->key === 'period') {
            $this->snapshots->ensureFor($user, $period);
        }

        $progress = $this->budgetProgress->forPeriod($user, $period);

        return $progress['has_budget'] ? $progress : null;
    }
}
<?php

namespace App\Domain\Finance\Budgets\Services;

use App\Models\FinancialPeriod;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;

class BudgetAlertService
{
    public function __construct(
        private readonly BudgetSnapshotService $snapshots,
        private readonly BudgetProgressService $progress,
    ) {}

    public function overbudgetMessage(User $user, Transaction $transaction): ?string
    {
        if ($transaction->category_id === null || $transaction->financial_period_id === null) {
            return null;
        }

        $period = FinancialPeriod::find($transaction->financial_period_id);
        $today = CarbonImmutable::today();

        // Periode berjalan yang belum punya snapshot dibekukan dulu agar pengeluaran pertama pun terpantau
        if ($period->start_date->lessThanOrEqualTo($today) && $period->end_date->greaterThanOrEqualTo($today)) {
            $this->snapshots->ensureFor($user, $period);
        }

        $item = collect($this->progress->forPeriod($user, $period)['items'])
            ->firstWhere('category_id', $transaction->category_id);

        if (! $item || $item['overbudget'] <= 0) {
            return null;
        }

        return sprintf(
            'Pengeluaran %s sudah melewati anggaran sebesar Rp%s.',
            $item['category_name'],
            number_format($item['overbudget'], 0, ',', '.'),
        );
    }
}
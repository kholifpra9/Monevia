<?php

namespace App\Domain\Finance\Loans\Services;

use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class LoanQueryService
{
    public function __construct(
        private readonly CalculateAccountBalanceService $balances,
        private readonly LoanStatusService $status,
    ) {}

    /** @return list<array<string, mixed>> */
    public function listFor(User $user): array
    {
        $loans = Loan::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', LoanStatus::Cancelled->value)
            ->orderByDesc('loan_date')
            ->orderByDesc('created_at')
            ->get();

        $balances = $this->balances->forLedgerAccountIds($loans->pluck('ledger_account_id')->all());
        $today = CarbonImmutable::today();

        return $loans
            ->map(fn (Loan $loan) => $this->present($loan, max(0, $balances[$loan->ledger_account_id] ?? 0), $today))
            ->sortBy([['is_closed', 'asc'], ['loan_date', 'desc']])
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    public function present(Loan $loan, int $outstanding, CarbonInterface $today): array
    {
        $status = $this->status->display($loan, $outstanding, $today);
        $repaid = $status === LoanStatus::Cancelled ? 0 : $loan->original_amount - $outstanding;

        return [
            'id' => $loan->id,
            'direction' => $loan->direction->value,
            'contact_name' => $loan->contact_name,
            'original_amount' => $loan->original_amount,
            'repaid' => $repaid,
            'outstanding' => $outstanding,
            // Hanya untuk tampilan
            'progress' => $loan->original_amount > 0 ? (int) round($repaid / $loan->original_amount * 100) : 0,
            'loan_date' => $loan->loan_date->toDateString(),
            'due_date' => $loan->due_date?->toDateString(),
            'notes' => $loan->notes,
            'status' => $status->value,
            'is_closed' => in_array($status, [LoanStatus::FullyPaid, LoanStatus::Cancelled], true),
        ];
    }
}
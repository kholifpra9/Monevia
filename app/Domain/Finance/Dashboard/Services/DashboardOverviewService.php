<?php

namespace App\Domain\Finance\Dashboard\Services;

use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Domain\Finance\Loans\Services\LoanSummaryService;
use App\Domain\Finance\Reports\Services\CashFlowService;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Enums\AccountType;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\User;
use Carbon\CarbonInterface;

class DashboardOverviewService
{
    public function __construct(
        private readonly CalculateAccountBalanceService $balances,
        private readonly ProtectedFundService $protectedFunds,
        private readonly LoanSummaryService $loans,
        private readonly CashFlowService $cashFlow,
    ) {}

    /**
     * @return array{
     *     liquid_balance: int,
     *     cash_balance: int,
     *     primary_account: ?array,
     *     accounts: list<array>,
     *     period: array{start: string, end: string, income: int, expense: int, net: int},
     * }
     */
    public function build(User $user, CarbonInterface $from, CarbonInterface $to): array
    {
        $accounts = $user->accounts()->active()->orderBy('display_order')->get();
        $balanceMap = $this->balances->forAccounts($accounts);

        $protectedMap = $this->protectedFunds->protectedByAccount($user);
        $protectedTotal = (int) $accounts->sum(fn (Account $a) => $protectedMap[$a->id] ?? 0);
        $liquid = array_sum($balanceMap);

        ['receivables' => $receivables, 'payables' => $payables] = $this->loans->totals($user);

        $items = $accounts->map(fn (Account $a) => [
            'id' => $a->id,
            'name' => $a->name,
            'account_type' => $a->account_type->value,
            'provider_name' => $a->provider_name,
            'is_primary' => $a->is_primary,
            'balance' => $balanceMap[$a->id],
        ])->values();

        $cash = $accounts
            ->filter(fn (Account $a) => $a->account_type === AccountType::Cash)
            ->sum(fn (Account $a) => $balanceMap[$a->id]);

        ['income' => $income, 'expense' => $expense, 'adjustment' => $adjustment] = $this->cashFlow->totals($user, $from, $to);

        return [
            'liquid_balance' => $liquid,
            'protected_funds' => $protectedTotal,
            'available_balance' => $liquid - $protectedTotal,
            'cash_balance' => (int) $cash,
            'primary_account' => $items->firstWhere('is_primary', true),
            'accounts' => $items->all(),
            'period' => [
                'start' => $from->toDateString(),
                'end' => $to->toDateString(),
                'income' => $income,
                'expense' => $expense,
                'net' => $income - $expense,
                'adjustment' => $adjustment,
            ],
            'receivables' => $receivables,
            'payables' => $payables,
            'net_financial_position' => $liquid + $receivables - $payables,
        ];
    }

    /**
     * Ledger sistem (penyesuaian saldo) tidak dihitung sebagai pemasukan/pengeluaran,
     * melainkan dilaporkan terpisah sebagai 'adjustment' (selisih lebih dikurangi selisih kurang).
     *
     * @return array{income: int, expense: int, adjustment: int}
     */
    private function periodTotals(User $user, CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = JournalEntry::query()
            ->join('transactions', 'transactions.id', '=', 'journal_entries.transaction_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_entries.ledger_account_id')
            ->where('transactions.user_id', $user->id)
            ->whereBetween('transactions.transaction_date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('ledger_accounts.account_class', ['income', 'expense'])
            ->groupBy('ledger_accounts.account_class', 'ledger_accounts.is_system')
            ->selectRaw('ledger_accounts.account_class AS class, ledger_accounts.is_system AS is_system, SUM(journal_entries.debit_amount) AS debit, SUM(journal_entries.credit_amount) AS credit')
            ->get();

        $income = 0;
        $expense = 0;
        $adjustment = 0;

        foreach ($rows as $row) {
            $debit = (int) $row->debit;
            $credit = (int) $row->credit;
            $isSystem = in_array($row->is_system, [true, 1, '1', 't', 'true'], true);

            if ($row->class === 'income') {
                $net = $credit - $debit;
                $isSystem ? $adjustment += $net : $income += $net;
            } else {
                $net = $debit - $credit;
                $isSystem ? $adjustment -= $net : $expense += $net;
            }
        }

        return ['income' => $income, 'expense' => $expense, 'adjustment' => $adjustment];
    }
}
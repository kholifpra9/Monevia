<?php

namespace App\Domain\Finance\Dashboard\Services;

use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Domain\Finance\Loans\Services\LoanSummaryService;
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

        ['income' => $income, 'expense' => $expense] = $this->periodTotals($user, $from, $to);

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
            ],
            'receivables' => $receivables,
            'payables' => $payables,
            'net_financial_position' => $liquid + $receivables - $payables,
        ];
    }

    /**
     * Pemasukan dan pengeluaran dihitung dari jurnal pada ledger account kelas income/expense.
     * Transfer, saldo awal, dan (nanti) pinjaman tidak ikut karena tidak menyentuh kelas tersebut.
     * Transaksi yang direversal ikut nol karena jurnal pembaliknya meniadakan jurnal aslinya.
     *
     * @return array{income: int, expense: int}
     */
    private function periodTotals(User $user, CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = JournalEntry::query()
            ->join('transactions', 'transactions.id', '=', 'journal_entries.transaction_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_entries.ledger_account_id')
            ->where('transactions.user_id', $user->id)
            ->whereBetween('transactions.transaction_date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('ledger_accounts.account_class', ['income', 'expense'])
            ->groupBy('ledger_accounts.account_class')
            ->selectRaw('ledger_accounts.account_class AS class, SUM(journal_entries.debit_amount) AS debit, SUM(journal_entries.credit_amount) AS credit')
            ->get()
            ->keyBy('class');

        $income = $rows->get('income');
        $expense = $rows->get('expense');

        return [
            'income' => $income ? (int) $income->credit - (int) $income->debit : 0,
            'expense' => $expense ? (int) $expense->debit - (int) $expense->credit : 0,
        ];
    }
}
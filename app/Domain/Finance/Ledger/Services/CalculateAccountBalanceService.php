<?php

namespace App\Domain\Finance\Ledger\Services;

use App\Enums\NormalBalance;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use Illuminate\Database\Eloquent\Collection;

class CalculateAccountBalanceService
{
    public function forLedgerAccount(LedgerAccount $ledgerAccount): int
    {
        $totals = JournalEntry::query()
            ->where('ledger_account_id', $ledgerAccount->id)
            ->selectRaw('COALESCE(SUM(debit_amount), 0) AS debit, COALESCE(SUM(credit_amount), 0) AS credit')
            ->first();

        $debit = (int) $totals->debit;
        $credit = (int) $totals->credit;

        return $ledgerAccount->normal_balance === NormalBalance::Debit
            ? $debit - $credit
            : $credit - $debit;
    }

    public function forAccount(Account $account): int
    {
        return $this->forAccounts(
            new Collection([$account])
        )[$account->id] ?? 0;
    }

    /**
     * @param  Collection<int, Account>  $accounts
     * @return array<string, int>  account id => saldo
     */
    public function forAccounts(Collection $accounts): array
    {
        $accounts->loadMissing('ledgerAccount');

        $totals = JournalEntry::query()
            ->whereIn('ledger_account_id', $accounts->pluck('ledger_account_id'))
            ->groupBy('ledger_account_id')
            ->selectRaw('ledger_account_id, SUM(debit_amount) AS debit, SUM(credit_amount) AS credit')
            ->get()
            ->keyBy('ledger_account_id');

        return $accounts->mapWithKeys(function (Account $account) use ($totals) {
            $row = $totals->get($account->ledger_account_id);
            $debit = (int) ($row->debit ?? 0);
            $credit = (int) ($row->credit ?? 0);

            $balance = $account->ledgerAccount->normal_balance === NormalBalance::Debit
                ? $debit - $credit
                : $credit - $debit;

            return [$account->id => $balance];
        })->all();
    }

    /**
     * @param  list<string>  $ledgerAccountIds
     * @return array<string, int>  ledger account id => saldo
     */
    public function forLedgerAccountIds(array $ledgerAccountIds): array
    {
        if ($ledgerAccountIds === []) {
            return [];
        }

        $totals = JournalEntry::query()
            ->whereIn('ledger_account_id', $ledgerAccountIds)
            ->groupBy('ledger_account_id')
            ->selectRaw('ledger_account_id, SUM(debit_amount) AS debit, SUM(credit_amount) AS credit')
            ->get()
            ->keyBy('ledger_account_id');

        return LedgerAccount::query()
            ->whereIn('id', $ledgerAccountIds)
            ->get(['id', 'normal_balance'])
            ->mapWithKeys(function (LedgerAccount $ledger) use ($totals) {
                $row = $totals->get($ledger->id);
                $debit = (int) ($row->debit ?? 0);
                $credit = (int) ($row->credit ?? 0);

                return [$ledger->id => $ledger->normal_balance === NormalBalance::Debit ? $debit - $credit : $credit - $debit];
            })
            ->all();
    }
}
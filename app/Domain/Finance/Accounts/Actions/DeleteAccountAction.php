<?php

namespace App\Domain\Finance\Accounts\Actions;

use App\Domain\Finance\Accounts\Exceptions\InvalidAccountOperationException;
use App\Models\Account;
use App\Models\LedgerAccount;
use App\Models\SavingsFundEntry;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteAccountAction
{
    public function execute(User $user, Account $account): void
    {
        DB::transaction(function () use ($user, $account) {
            $account = Account::query()->where('user_id', $user->id)->whereKey($account->id)->lockForUpdate()->firstOrFail();

            $hasTransactions = Transaction::query()
                ->where('user_id', $user->id)
                ->where(fn ($q) => $q->where('from_account_id', $account->id)->orWhere('to_account_id', $account->id))
                ->exists();

            if ($hasTransactions || SavingsFundEntry::where('account_id', $account->id)->exists()) {
                throw new InvalidAccountOperationException('Rekening yang sudah memiliki transaksi tidak dapat dihapus. Arsipkan saja.');
            }

            if ($account->is_primary && Account::where('user_id', $user->id)->whereKeyNot($account->id)->exists()) {
                throw new InvalidAccountOperationException('Jadikan rekening lain sebagai utama sebelum menghapus rekening ini.');
            }

            $ledgerId = $account->ledger_account_id;
            $account->delete();
            LedgerAccount::whereKey($ledgerId)->delete();
        });
    }
}
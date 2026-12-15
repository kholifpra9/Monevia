<?php

namespace App\Domain\Finance\Reports\Services\Concerns;

use App\Models\Account;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

trait LedgerQueries
{
    protected function entries(User $user): Builder
    {
        return DB::table('journal_entries as je')
            ->join('transactions as t', 't.id', '=', 'je.transaction_id')
            ->join('ledger_accounts as la', 'la.id', '=', 'je.ledger_account_id')
            ->where('t.user_id', $user->id);
    }

    /** @return list<string> ledger account milik seluruh rekening user (termasuk yang diarsipkan) */
    protected function accountLedgerIds(User $user): array
    {
        return Account::query()->where('user_id', $user->id)->pluck('ledger_account_id')->all();
    }
}
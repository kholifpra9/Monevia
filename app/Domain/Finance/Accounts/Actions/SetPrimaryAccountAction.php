<?php

namespace App\Domain\Finance\Accounts\Actions;

use App\Domain\Finance\Transactions\Services\TransactionGuard;
use App\Models\Account;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SetPrimaryAccountAction
{
    public function __construct(private readonly TransactionGuard $guard) {}

    public function execute(User $user, Account $account): Account
    {
        return DB::transaction(function () use ($user, $account) {
            $account = $this->guard->account($user, $account->id, lock: true); // harus milik user dan aktif

            // Lepas yang lama dulu karena ada unique partial index
            Account::where('user_id', $user->id)->where('is_primary', true)->update(['is_primary' => false]);
            $account->update(['is_primary' => true]);

            return $account;
        });
    }
}
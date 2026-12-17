<?php

namespace App\Domain\Finance\Accounts\Actions;

use App\Domain\Finance\Accounts\Exceptions\InvalidAccountOperationException;
use App\Models\Account;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReorderAccountsAction
{
    /** @param  list<string>  $ids  seluruh rekening aktif, sesuai urutan baru */
    public function execute(User $user, array $ids): void
    {
        DB::transaction(function () use ($user, $ids) {
            $active = Account::where('user_id', $user->id)->where('status', 'active')->lockForUpdate()->pluck('id')->all();

            if (count($ids) !== count($active) || array_diff($ids, $active) !== []) {
                throw new InvalidAccountOperationException('Daftar urutan tidak sesuai dengan rekening aktif.');
            }

            foreach (array_values($ids) as $index => $id) {
                Account::whereKey($id)->update(['display_order' => $index]);
            }
        });
    }
}
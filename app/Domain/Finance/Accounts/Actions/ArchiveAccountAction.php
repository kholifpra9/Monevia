<?php

namespace App\Domain\Finance\Accounts\Actions;

use App\Domain\Finance\Accounts\Exceptions\InvalidAccountOperationException;
use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Enums\AccountStatus;
use App\Models\Account;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ArchiveAccountAction
{
    public function __construct(
        private readonly CalculateAccountBalanceService $balances,
        private readonly ProtectedFundService $protectedFunds,
    ) {}

    public function execute(User $user, Account $account): Account
    {
        return DB::transaction(function () use ($user, $account) {
            $account = Account::query()->where('user_id', $user->id)->whereKey($account->id)->lockForUpdate()->firstOrFail();

            if ($account->status !== AccountStatus::Active) {
                throw new InvalidAccountOperationException('Rekening sudah diarsipkan.');
            }

            if ($account->is_primary) {
                throw new InvalidAccountOperationException('Rekening utama tidak dapat diarsipkan. Jadikan rekening lain sebagai utama terlebih dahulu.');
            }

            if ($this->balances->forAccount($account) !== 0) {
                throw new InvalidAccountOperationException('Saldo rekening harus nol sebelum diarsipkan. Pindahkan uangnya atau gunakan Sesuaikan Saldo.');
            }

            // Pengaman: secara aturan tidak mungkin (Dana Aman tidak boleh melebihi saldo), tetap diperiksa
            if ($this->protectedFunds->protectedOnAccount($account) !== 0) {
                throw new InvalidAccountOperationException('Rekening masih menyimpan Dana Aman. Lepas dananya terlebih dahulu.');
            }

            $account->update(['status' => AccountStatus::Archived]);

            return $account;
        });
    }
}
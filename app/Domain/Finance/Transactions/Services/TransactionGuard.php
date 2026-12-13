<?php

namespace App\Domain\Finance\Transactions\Services;

use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Domain\Finance\Transactions\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Domain\Finance\Transactions\Exceptions\ProtectedFundsInUseException;
use App\Enums\AccountStatus;
use App\Enums\CategoryType;
use App\Models\Account;
use App\Models\Category;
use App\Models\User;

class TransactionGuard
{
    public function __construct(
        private readonly CalculateAccountBalanceService $balances,
        private readonly ProtectedFundService $protectedFunds,
    ) {}

    /**
     * Akun harus milik user dan aktif.
     * Jika bukan milik user, ModelNotFoundException dilempar (jadi 404, tidak membocorkan keberadaan data).
     * $lock = true mengunci baris akun agar dua pengeluaran bersamaan tidak sama-sama lolos cek saldo.
     */
    public function account(User $user, string $accountId, bool $lock = false): Account
    {
        $query = Account::query()->where('user_id', $user->id)->whereKey($accountId);

        if ($lock) {
            $query->lockForUpdate();
        }

        $account = $query->firstOrFail();

        if ($account->status !== AccountStatus::Active) {
            throw new InvalidTransactionException("Akun {$account->name} sudah diarsipkan.");
        }

        return $account;
    }

    public function category(User $user, string $categoryId, CategoryType $expectedType): Category
    {
        $category = Category::query()
            ->where('user_id', $user->id)
            ->whereKey($categoryId)
            ->firstOrFail();

        if ($category->category_type !== $expectedType) {
            throw new InvalidTransactionException('Jenis kategori tidak sesuai dengan jenis transaksi.');
        }

        if (! $category->is_active) {
            throw new InvalidTransactionException("Kategori {$category->name} sudah dinonaktifkan.");
        }

        return $category;
    }

    public function assertSufficientBalance(Account $account, int $amount, int $protectedDraw = 0): void
    {
        $balance = $this->balances->forAccount($account);

        if ($balance < $amount) {
            $formatted = number_format($balance, 0, ',', '.');

            throw new InsufficientBalanceException(
                "Saldo {$account->name} tidak cukup. Saldo saat ini Rp{$formatted}."
            );
        }

        // Dana terlindungi yang tetap tertahan setelah transaksi ini
        $stillProtected = max(0, $this->protectedFunds->protectedOnAccount($account) - $protectedDraw);
        $available = $balance - $stillProtected;

        if ($amount > $available) {
            $formatted = number_format(max(0, $available), 0, ',', '.');

            throw new ProtectedFundsInUseException(
                "Saldo {$account->name} yang bebas dipakai hanya Rp{$formatted}, sisanya Dana Aman. ".
                'Pilih dana yang dipakai atau kurangi nominal.'
            );
        }
    }
}
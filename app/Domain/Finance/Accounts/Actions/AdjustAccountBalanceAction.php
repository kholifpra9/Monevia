<?php

namespace App\Domain\Finance\Accounts\Actions;

use App\Domain\Finance\Accounts\Exceptions\InvalidAdjustmentException;
use App\Domain\Finance\Accounts\Exceptions\StaleBalanceException;
use App\Domain\Finance\Ledger\Actions\PostTransactionAction;
use App\Domain\Finance\Ledger\Data\JournalLine;
use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Domain\Finance\Ledger\Services\SystemLedgerAccountService;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Domain\Finance\Transactions\Services\TransactionGuard;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class AdjustAccountBalanceAction
{
    public function __construct(
        private readonly PostTransactionAction $postTransaction,
        private readonly TransactionGuard $guard,
        private readonly CalculateAccountBalanceService $balances,
        private readonly ProtectedFundService $protectedFunds,
        private readonly SystemLedgerAccountService $systemLedger,
    ) {}

    /**
     * @param  int  $expectedBalance  saldo yang dilihat user saat mengisi form
     * @param  int  $actualBalance    saldo sebenarnya menurut user
     */
    public function execute(
        User $user,
        string $accountId,
        int $expectedBalance,
        int $actualBalance,
        string $reason,
        CarbonInterface|string|null $date = null,
    ): Transaction {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidAdjustmentException('Alasan penyesuaian wajib diisi.');
        }

        if ($actualBalance < 0) {
            throw new InvalidAdjustmentException('Saldo aktual tidak boleh negatif.');
        }

        $day = $date === null
            ? CarbonImmutable::today()
            : CarbonImmutable::parse($date instanceof CarbonInterface ? $date->toDateString() : $date);

        return DB::transaction(function () use ($user, $accountId, $expectedBalance, $actualBalance, $reason, $day) {
            // Kunci rekening: tidak ada transaksi lain yang bisa menyelip saat selisih dihitung
            $account = $this->guard->account($user, $accountId, lock: true);
            $current = $this->balances->forAccount($account);

            if ($current !== $expectedBalance) {
                $formatted = number_format($current, 0, ',', '.');

                throw new StaleBalanceException(
                    "Saldo {$account->name} berubah sejak halaman dimuat (sekarang Rp{$formatted}). Muat ulang lalu coba lagi."
                );
            }

            $delta = $actualBalance - $current;

            if ($delta === 0) {
                throw new InvalidAdjustmentException('Saldo aktual sama dengan saldo di aplikasi, tidak ada selisih.');
            }

            $protected = $this->protectedFunds->protectedOnAccount($account);

            if ($actualBalance < $protected) {
                $formatted = number_format($protected, 0, ',', '.');

                throw new InvalidAdjustmentException(
                    "Saldo aktual lebih kecil dari Dana Aman di rekening ini (Rp{$formatted}). Lepas dana yang tidak lagi ada terlebih dahulu."
                );
            }

            $amount = abs($delta);
            $gain = $delta > 0;

            return $this->postTransaction->execute($user, [
                'transaction_type' => TransactionType::Adjustment,
                'amount' => $amount,
                'from_account_id' => $gain ? null : $account->id,
                'to_account_id' => $gain ? $account->id : null,
                'transaction_date' => $day->toDateString(),
                'description' => $reason,
            ], $gain
                ? [
                    new JournalLine($account->ledger_account_id, debit: $amount),
                    new JournalLine($this->systemLedger->adjustmentGain($user)->id, credit: $amount),
                ]
                : [
                    new JournalLine($this->systemLedger->adjustmentLoss($user)->id, debit: $amount),
                    new JournalLine($account->ledger_account_id, credit: $amount),
                ]);
        });
    }
}
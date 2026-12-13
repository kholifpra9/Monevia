<?php

namespace App\Domain\Finance\Savings\Actions;

use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Domain\Finance\Savings\Exceptions\InsufficientFundException;
use App\Domain\Finance\Savings\Exceptions\InvalidSavingsOperationException;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Domain\Finance\Transactions\Services\TransactionGuard;
use App\Enums\SavingsEntryType;
use App\Enums\SavingsFundStatus;
use App\Models\SavingsFund;
use App\Models\SavingsFundEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class AllocateProtectedFundAction
{
    public function __construct(
        private readonly TransactionGuard $guard,
        private readonly CalculateAccountBalanceService $balances,
        private readonly ProtectedFundService $protectedFunds,
    ) {}

    public function execute(
        User $user,
        SavingsFund $fund,
        string $accountId,
        int $amount,
        CarbonInterface|string|null $date = null,
        ?string $notes = null,
        ?string $linkedTransactionId = null,
    ): SavingsFundEntry {
        if ($fund->user_id !== $user->id) {
            throw (new ModelNotFoundException)->setModel(SavingsFund::class);
        }

        if ($fund->status !== SavingsFundStatus::Active) {
            throw new InvalidSavingsOperationException('Dana ini sudah diarsipkan.');
        }

        if ($amount <= 0) {
            throw new InvalidSavingsOperationException('Nominal harus lebih besar dari nol.');
        }

        return DB::transaction(function () use ($user, $fund, $accountId, $amount, $date, $notes, $linkedTransactionId) {
            // Kunci baris akun agar dua alokasi bersamaan tidak sama-sama lolos
            $account = $this->guard->account($user, $accountId, lock: true);

            $free = $this->balances->forAccount($account) - $this->protectedFunds->protectedOnAccount($account);

            if ($amount > $free) {
                $formatted = number_format(max(0, $free), 0, ',', '.');

                throw new InsufficientFundException(
                    "Saldo {$account->name} yang belum dilindungi hanya Rp{$formatted}."
                );
            }

            return SavingsFundEntry::create([
                'user_id' => $user->id,
                'fund_id' => $fund->id,
                'account_id' => $account->id,
                'entry_type' => SavingsEntryType::Allocation,
                'amount' => $amount,
                'linked_transaction_id' => $linkedTransactionId,
                'transaction_date' => $this->day($date),
                'notes' => $notes,
            ]);
        });
    }

    private function day(CarbonInterface|string|null $date): string
    {
        if ($date === null) {
            return CarbonImmutable::today()->toDateString();
        }

        return $date instanceof CarbonInterface ? $date->toDateString() : CarbonImmutable::parse($date)->toDateString();
    }
}
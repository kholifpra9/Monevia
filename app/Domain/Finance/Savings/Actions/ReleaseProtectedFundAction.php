<?php

namespace App\Domain\Finance\Savings\Actions;

use App\Domain\Finance\Savings\Exceptions\InsufficientFundException;
use App\Domain\Finance\Savings\Exceptions\InvalidSavingsOperationException;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Enums\SavingsEntryType;
use App\Models\Account;
use App\Models\SavingsFund;
use App\Models\SavingsFundEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class ReleaseProtectedFundAction
{
    public function __construct(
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

        if ($amount <= 0) {
            throw new InvalidSavingsOperationException('Nominal harus lebih besar dari nol.');
        }

        return DB::transaction(function () use ($user, $fund, $accountId, $amount, $date, $notes, $linkedTransactionId) {
            // Rekening yang sudah diarsipkan tetap boleh dilepas dananya
            $account = Account::query()
                ->where('user_id', $user->id)
                ->whereKey($accountId)
                ->lockForUpdate()
                ->firstOrFail();

            $held = $this->protectedFunds->fundBalanceOnAccount($fund, $account->id);

            if ($amount > $held) {
                $formatted = number_format($held, 0, ',', '.');

                throw new InsufficientFundException(
                    "Dana {$fund->name} di {$account->name} hanya Rp{$formatted}."
                );
            }

            return SavingsFundEntry::create([
                'user_id' => $user->id,
                'fund_id' => $fund->id,
                'account_id' => $account->id,
                'entry_type' => SavingsEntryType::Release,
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
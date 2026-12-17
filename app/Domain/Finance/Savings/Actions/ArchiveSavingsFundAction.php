<?php

namespace App\Domain\Finance\Savings\Actions;

use App\Domain\Finance\Savings\Exceptions\InvalidSavingsOperationException;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Enums\SavingsFundStatus;
use App\Models\SavingsFund;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ArchiveSavingsFundAction
{
    public function __construct(private readonly ProtectedFundService $protectedFunds) {}

    public function archive(User $user, SavingsFund $fund): SavingsFund
    {
        return DB::transaction(function () use ($user, $fund) {
            $fund = SavingsFund::query()->where('user_id', $user->id)->whereKey($fund->id)->lockForUpdate()->firstOrFail();

            $balance = array_sum($this->protectedFunds->fundBalancesByAccount($user)[$fund->id] ?? []);

            if ($balance !== 0) {
                throw new InvalidSavingsOperationException('Saldo dana harus nol sebelum diarsipkan. Lepas atau gunakan dananya terlebih dahulu.');
            }

            $fund->update(['status' => SavingsFundStatus::Archived]);

            return $fund;
        });
    }

    public function restore(User $user, SavingsFund $fund): SavingsFund
    {
        $fund = SavingsFund::query()->where('user_id', $user->id)->findOrFail($fund->id);
        $fund->update(['status' => SavingsFundStatus::Active]);

        return $fund;
    }
}
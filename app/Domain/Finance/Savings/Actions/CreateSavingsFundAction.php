<?php

namespace App\Domain\Finance\Savings\Actions;

use App\Domain\Finance\Savings\Exceptions\DuplicateSavingsFundException;
use App\Domain\Finance\Savings\Exceptions\InvalidSavingsOperationException;
use App\Enums\SavingsFundStatus;
use App\Models\SavingsFund;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateSavingsFundAction
{
    public function __construct(
        private readonly AllocateProtectedFundAction $allocate,
    ) {}

    public function execute(
        User $user,
        string $name,
        int $targetAmount = 0,
        int $monthlyContributionTarget = 0,
        ?string $notes = null,
        ?string $initialAccountId = null,
        int $initialAmount = 0,
    ): SavingsFund {
        $name = trim(preg_replace('/\s+/u', ' ', $name));

        if ($name === '') {
            throw new InvalidSavingsOperationException('Nama dana tidak boleh kosong.');
        }

        return DB::transaction(function () use ($user, $name, $targetAmount, $monthlyContributionTarget, $notes, $initialAccountId, $initialAmount) {
            $exists = SavingsFund::query()
                ->where('user_id', $user->id)
                ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
                ->exists();

            if ($exists) {
                throw new DuplicateSavingsFundException("Dana {$name} sudah ada.");
            }

            $fund = SavingsFund::create([
                'user_id' => $user->id,
                'name' => $name,
                'target_amount' => max(0, $targetAmount),
                'monthly_contribution_target' => max(0, $monthlyContributionTarget),
                'status' => SavingsFundStatus::Active,
                'notes' => $notes,
            ]);

            if ($initialAmount > 0) {
                if ($initialAccountId === null) {
                    throw new InvalidSavingsOperationException('Pilih rekening untuk dana awal.');
                }

                $this->allocate->execute($user, $fund, $initialAccountId, $initialAmount, null, 'Dana awal');
            }

            return $fund;
        });
    }
}
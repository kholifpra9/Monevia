<?php

namespace App\Domain\Finance\Savings\Actions;

use App\Domain\Finance\Savings\Exceptions\DuplicateSavingsFundException;
use App\Models\SavingsFund;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateSavingsFundAction
{
    public function execute(User $user, SavingsFund $fund, string $name, int $target, int $monthly, ?string $notes): SavingsFund
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));

        return DB::transaction(function () use ($user, $fund, $name, $target, $monthly, $notes) {
            $fund = SavingsFund::query()->where('user_id', $user->id)->whereKey($fund->id)->lockForUpdate()->firstOrFail();

            $duplicate = SavingsFund::query()
                ->where('user_id', $user->id)
                ->whereKeyNot($fund->id)
                ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
                ->exists();

            if ($duplicate) {
                throw new DuplicateSavingsFundException("Dana {$name} sudah ada.");
            }

            $fund->update([
                'name' => $name,
                'target_amount' => max(0, $target),
                'monthly_contribution_target' => max(0, $monthly),
                'notes' => $notes,
            ]);

            return $fund;
        });
    }
}
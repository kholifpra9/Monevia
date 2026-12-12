<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Models\User;

// #[Signature('app:backfill-financial-periods')]
// #[Description('Command description')]
class BackfillFinancialPeriods extends Command
{
    protected $signature = 'finance:backfill-periods';

    protected $description = 'Mengisi financial_period_id pada transaksi yang belum punya periode';

    public function handle(FinancialPeriodService $periods): int
    {
        User::query()
            ->whereHas('transactions', fn ($q) => $q->whereNull('financial_period_id'))
            ->each(function (User $user) use ($periods) {
                $dates = $user->transactions()
                    ->whereNull('financial_period_id')
                    ->distinct()
                    ->pluck('transaction_date');

                foreach ($dates as $date) {
                    $period = $periods->resolve($user, $date);

                    $user->transactions()
                        ->whereDate('transaction_date', $date)
                        ->whereNull('financial_period_id')
                        ->update(['financial_period_id' => $period->id]);
                }

                $this->info("User {$user->id}: {$dates->count()} tanggal diproses.");
            });

        return self::SUCCESS;
    }
}

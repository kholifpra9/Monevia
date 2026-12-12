<?php

namespace App\Domain\Finance\Cycles\Actions;

use App\Domain\Finance\Cycles\Data\CycleRule;
use App\Domain\Finance\Cycles\Exceptions\CycleChangeNeedsConfirmationException;
use App\Domain\Finance\Cycles\Exceptions\InvalidCycleChangeException;
use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Enums\CycleType;
use App\Models\FinancialCycleSetting;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class ChangeFinancialCycleAction
{
    public function __construct(
        private readonly FinancialPeriodService $periods,
    ) {}

    public function execute(
        User $user,
        CycleType $type,
        ?int $anchorDay,
        CarbonInterface|string $effectiveFrom,
        ?string $label = null,
        bool $confirmed = false,
    ): FinancialCycleSetting {
        $effective = CarbonImmutable::parse(
            $effectiveFrom instanceof CarbonInterface ? $effectiveFrom->toDateString() : $effectiveFrom
        )->startOfDay();

        $anchor = $type === CycleType::CalendarMonthly ? null : $anchorDay;

        // Validasi anchor (melempar InvalidArgumentException jika di luar 1-31)
        new CycleRule($type, $anchor, $effective);

        return DB::transaction(function () use ($user, $type, $anchor, $effective, $label, $confirmed) {
            $current = $this->periods->currentRange($user);

            if ($effective->lessThan($current->start)) {
                throw new InvalidCycleChangeException(
                    'Tanggal efektif tidak boleh sebelum awal periode berjalan ('.$current->start->format('d-m-Y').').'
                );
            }

            if ($effective->lessThanOrEqualTo($current->end) && ! $confirmed) {
                throw new CycleChangeNeedsConfirmationException(
                    'Perubahan ini memengaruhi periode berjalan. Centang konfirmasi untuk melanjutkan.'
                );
            }

            $setting = FinancialCycleSetting::updateOrCreate(
                ['user_id' => $user->id, 'effective_from' => $effective->toDateString()],
                [
                    'cycle_type' => $type,
                    'anchor_day' => $anchor,
                    'timezone' => config('app.timezone'),
                    'cycle_label' => $label,
                ],
            );

            // Transaksi pada/setelah tanggal efektif dipindahkan ke periode barunya (sudah dikonfirmasi user)
            $dates = Transaction::query()
                ->where('user_id', $user->id)
                ->where('transaction_date', '>=', $effective->toDateString())
                ->distinct()
                ->pluck('transaction_date');

            foreach ($dates as $date) {
                $period = $this->periods->resolve($user, $date);

                Transaction::query()
                    ->where('user_id', $user->id)
                    ->whereDate('transaction_date', $date)
                    ->update(['financial_period_id' => $period->id]);
            }

            // Rapikan baris periode lama yang terpotong dan periode berjalan
            $this->periods->resolve($user, $effective->subDay());
            $this->periods->resolve($user, $effective);
            $this->periods->resolve($user, CarbonImmutable::today());

            return $setting;
        });
    }
}
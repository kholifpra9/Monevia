<?php

namespace App\Domain\Finance\Cycles\Services;

use App\Domain\Finance\Cycles\Data\CycleRule;
use App\Domain\Finance\Cycles\Data\PeriodRange;
use App\Enums\CycleType;
use App\Models\FinancialCycleSetting;
use App\Models\FinancialPeriod;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class FinancialPeriodService
{
    public function __construct(
        private readonly CalculateFinancialCycleService $cycles,
    ) {}

    public function rangeFor(User $user, CarbonInterface|string $date): PeriodRange
    {
        return $this->cycles->periodFor($this->toDay($date), $this->rulesFor($user));
    }

    public function currentRange(User $user): PeriodRange
    {
        return $this->rangeFor($user, CarbonImmutable::today());
    }

    public function previousRange(User $user): PeriodRange
    {
        return $this->cycles->previous($this->currentRange($user), $this->rulesFor($user));
    }

    /**
     * Mengembalikan baris financial_periods untuk tanggal tertentu (dibuat jika belum ada).
     * Batas periode diturunkan dari pengaturan, jadi baris yang batasnya berubah dirapikan di sini.
     */
    public function resolve(User $user, CarbonInterface|string $date): FinancialPeriod
    {
        $range = $this->rangeFor($user, $date);

        return FinancialPeriod::updateOrCreate(
            ['user_id' => $user->id, 'start_date' => $range->start->toDateString()],
            [
                'cycle_setting_id' => $range->rule->settingId,
                'end_date' => $range->end->toDateString(),
            ],
        );
    }

    /** @return list<CycleRule> */
    public function rulesFor(User $user): array
    {
        $settings = FinancialCycleSetting::query()
            ->where('user_id', $user->id)
            ->orderBy('effective_from')
            ->get();

        if ($settings->isEmpty()) {
            $settings = collect([
                FinancialCycleSetting::firstOrCreate(
                    ['user_id' => $user->id, 'effective_from' => FinancialCycleSetting::EPOCH],
                    ['cycle_type' => CycleType::CalendarMonthly, 'anchor_day' => null],
                ),
            ]);
        }

        return $settings->map(fn (FinancialCycleSetting $s) => new CycleRule(
            $s->cycle_type,
            $s->anchor_day,
            CarbonImmutable::parse($s->effective_from->toDateString()),
            $s->id,
        ))->values()->all();
    }

    private function toDay(CarbonInterface|string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date instanceof CarbonInterface ? $date->toDateString() : $date);
    }

    /** N periode terakhir, dari yang terlama ke yang terbaru (periode berjalan di ujung). @return list<PeriodRange> */
    public function recentRanges(User $user, int $count): array
    {
        $rules = $this->rulesFor($user);
        $range = $this->cycles->periodFor(CarbonImmutable::today(), $rules);
        $ranges = [$range];

        for ($i = 1; $i < $count; $i++) {
            $range = $this->cycles->previous($range, $rules);
            $ranges[] = $range;
        }

        return array_reverse($ranges);
    }
}
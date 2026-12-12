<?php

namespace App\Domain\Finance\Cycles\Services;

use App\Domain\Finance\Cycles\Data\CycleRule;
use App\Domain\Finance\Cycles\Data\PeriodRange;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class CalculateFinancialCycleService
{
    /** @param  list<CycleRule>  $rules */
    public function periodFor(CarbonInterface $date, array $rules): PeriodRange
    {
        if ($rules === []) {
            throw new InvalidArgumentException('Minimal satu aturan periode diperlukan.');
        }

        usort($rules, fn (CycleRule $a, CycleRule $b) => $a->effectiveFrom->startOfDay() <=> $b->effectiveFrom->startOfDay());

        $day = CarbonImmutable::parse($date->toDateString())->startOfDay();

        // Aturan aktif = yang tanggal efektifnya terakhir tidak melewati $day
        $index = 0;
        foreach ($rules as $i => $rule) {
            if ($rule->effectiveFrom->startOfDay()->lessThanOrEqualTo($day)) {
                $index = $i;
            }
        }

        $rule = $rules[$index];
        $effective = $rule->effectiveFrom->startOfDay();
        [$naturalStart, $naturalEnd] = $this->naturalPeriod($day, $rule->anchor());

        // Periode pertama dari aturan baru dimulai di tanggal efektif (kecuali aturan paling awal)
        $start = ($index === 0 || $naturalStart->greaterThanOrEqualTo($effective)) ? $naturalStart : $effective;

        // Periode terakhir dari aturan lama berakhir sehari sebelum aturan berikutnya berlaku
        $end = $naturalEnd;
        if (isset($rules[$index + 1])) {
            $limit = $rules[$index + 1]->effectiveFrom->startOfDay()->subDay();
            if ($limit->lessThan($end)) {
                $end = $limit;
            }
        }

        return new PeriodRange($start, $end, $rule);
    }

    /** @param  list<CycleRule>  $rules */
    public function previous(PeriodRange $period, array $rules): PeriodRange
    {
        return $this->periodFor($period->start->subDay(), $rules);
    }

    /** @param  list<CycleRule>  $rules */
    public function next(PeriodRange $period, array $rules): PeriodRange
    {
        return $this->periodFor($period->end->addDay(), $rules);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function naturalPeriod(CarbonImmutable $day, int $anchor): array
    {
        $thisMonthStart = $this->anchorInMonth($day->startOfMonth(), $anchor);

        $start = $day->greaterThanOrEqualTo($thisMonthStart)
            ? $thisMonthStart
            : $this->anchorInMonth($day->startOfMonth()->subMonthNoOverflow(), $anchor);

        $nextStart = $this->anchorInMonth($start->startOfMonth()->addMonthNoOverflow(), $anchor);

        return [$start, $nextStart->subDay()];
    }

    /** Anchor 31 di bulan 30 hari (atau Februari) memakai hari terakhir bulan tersebut. */
    private function anchorInMonth(CarbonImmutable $firstOfMonth, int $anchor): CarbonImmutable
    {
        return $firstOfMonth->setDate(
            $firstOfMonth->year,
            $firstOfMonth->month,
            min($anchor, $firstOfMonth->daysInMonth),
        );
    }
}
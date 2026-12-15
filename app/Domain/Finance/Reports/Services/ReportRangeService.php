<?php

namespace App\Domain\Finance\Reports\Services;

use App\Domain\Finance\Cycles\Data\PeriodRange;
use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Domain\Finance\Reports\Data\ReportRange;
use App\Models\User;
use Carbon\CarbonImmutable;

class ReportRangeService
{
    public function __construct(
        private readonly FinancialPeriodService $periods,
    ) {}

    /** @param  array<string, mixed>  $input  hasil validasi ReportRequest */
    public function resolve(User $user, array $input): ReportRange
    {
        $key = $input['range'] ?? 'period';
        $today = CarbonImmutable::today();

        return match ($key) {
            'previous_period' => $this->fromPeriod('previous_period', $this->periods->previousRange($user)),
            'month' => new ReportRange('month', $today->startOfMonth(), $today->endOfMonth()->startOfDay(), false),
            'last_month' => $this->lastMonth($today),
            'custom' => new ReportRange(
                'custom',
                CarbonImmutable::parse($input['from'])->startOfDay(),
                CarbonImmutable::parse($input['to'])->startOfDay(),
                false,
            ),
            default => $this->fromPeriod('period', $this->periods->currentRange($user)),
        };
    }

    private function fromPeriod(string $key, PeriodRange $range): ReportRange
    {
        return new ReportRange($key, $range->start, $range->end, true);
    }

    private function lastMonth(CarbonImmutable $today): ReportRange
    {
        $start = $today->subMonthNoOverflow()->startOfMonth();

        return new ReportRange('last_month', $start, $start->endOfMonth()->startOfDay(), false);
    }
}
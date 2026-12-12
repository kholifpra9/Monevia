<?php

use App\Domain\Finance\Cycles\Data\CycleRule;
use App\Domain\Finance\Cycles\Services\CalculateFinancialCycleService;
use App\Enums\CycleType;
use Carbon\CarbonImmutable;

function cycleRule(CycleType $type, ?int $anchor = null, string $from = '2026-01-01'): CycleRule
{
    return new CycleRule($type, $anchor, CarbonImmutable::parse($from));
}

/** @param  list<CycleRule>  $rules */
function periodOf(string $date, array $rules): array
{
    $p = (new CalculateFinancialCycleService)->periodFor(CarbonImmutable::parse($date), $rules);

    return [$p->start->toDateString(), $p->end->toDateString()];
}

it('follows the calendar month', function () {
    $rules = [cycleRule(CycleType::CalendarMonthly)];

    expect(periodOf('2026-12-11', $rules))->toBe(['2026-12-01', '2026-12-31'])
        ->and(periodOf('2027-02-15', $rules))->toBe(['2027-02-01', '2027-02-28']);
});

it('follows a payday on the 26th', function (string $date, string $start, string $end) {
    expect(periodOf($date, [cycleRule(CycleType::Payday, 26)]))->toBe([$start, $end]);
})->with([
    'mid period' => ['2026-12-11', '2026-11-26', '2026-12-25'],
    'last day of the period' => ['2026-12-25', '2026-11-26', '2026-12-25'],
    'first day of next period' => ['2026-12-26', '2026-12-26', '2027-01-25'],
    'across the new year' => ['2027-01-10', '2026-12-26', '2027-01-25'],
]);

it('follows a custom anchor on the 11th', function (string $date, string $start, string $end) {
    expect(periodOf($date, [cycleRule(CycleType::Custom, 11)]))->toBe([$start, $end]);
})->with([
    ['2026-12-11', '2026-12-11', '2027-01-10'],
    ['2026-12-10', '2026-11-11', '2026-12-10'],
]);

it('adjusts anchor 31 to the end of shorter months', function (string $date, string $start, string $end) {
    expect(periodOf($date, [cycleRule(CycleType::Custom, 31)]))->toBe([$start, $end]);
})->with([
    ['2027-01-31', '2027-01-31', '2027-02-27'],
    ['2027-02-27', '2027-01-31', '2027-02-27'],
    ['2027-02-28', '2027-02-28', '2027-03-30'],
    ['2027-03-31', '2027-03-31', '2027-04-29'],
    ['2027-04-30', '2027-04-30', '2027-05-30'],
    'leap year start' => ['2028-02-29', '2028-02-29', '2028-03-30'],
    'leap year before start' => ['2028-02-28', '2028-01-31', '2028-02-28'],
]);

it('truncates the old period when a new cycle takes effect (AC-20)', function (string $date, string $start, string $end) {
    $rules = [
        cycleRule(CycleType::CalendarMonthly),
        cycleRule(CycleType::Payday, 26, '2026-12-26'),
    ];

    expect(periodOf($date, $rules))->toBe([$start, $end]);
})->with([
    'before the change' => ['2026-11-15', '2026-11-01', '2026-11-30'],
    'old period is cut short' => ['2026-12-20', '2026-12-01', '2026-12-25'],
    'last day of the old rule' => ['2026-12-25', '2026-12-01', '2026-12-25'],
    'first day of the new rule' => ['2026-12-26', '2026-12-26', '2027-01-25'],
    'rest of the new period' => ['2026-12-31', '2026-12-26', '2027-01-25'],
]);

it('starts the first period at the effective date when it is mid period', function (string $date, string $start, string $end) {
    $rules = [
        cycleRule(CycleType::CalendarMonthly),
        cycleRule(CycleType::Payday, 26, '2026-12-12'),
    ];

    expect(periodOf($date, $rules))->toBe([$start, $end]);
})->with([
    ['2026-12-11', '2026-12-01', '2026-12-11'],
    ['2026-12-12', '2026-12-12', '2026-12-25'],
    ['2026-12-26', '2026-12-26', '2027-01-25'],
]);

it('uses the first rule for dates before it takes effect', function () {
    expect(periodOf('2026-12-01', [cycleRule(CycleType::Payday, 26, '2026-12-26')]))
        ->toBe(['2026-11-26', '2026-12-25']);
});

it('never overlaps or leaves gaps between consecutive periods', function () {
    $service = new CalculateFinancialCycleService;
    $rules = [
        cycleRule(CycleType::CalendarMonthly),
        cycleRule(CycleType::Payday, 26, '2026-12-12'),
        cycleRule(CycleType::Custom, 31, '2027-03-05'),
    ];

    $period = $service->periodFor(CarbonImmutable::parse('2026-06-15'), $rules);

    for ($i = 0; $i < 30; $i++) {
        $next = $service->next($period, $rules);

        expect($next->start->toDateString())->toBe($period->end->addDay()->toDateString())
            ->and($next->start->lessThanOrEqualTo($next->end))->toBeTrue();

        $period = $next;
    }
});

it('navigates to the previous and next period', function () {
    $service = new CalculateFinancialCycleService;
    $rules = [cycleRule(CycleType::Payday, 26)];
    $current = $service->periodFor(CarbonImmutable::parse('2026-12-11'), $rules);

    $previous = $service->previous($current, $rules);
    $next = $service->next($current, $rules);

    expect([$previous->start->toDateString(), $previous->end->toDateString()])->toBe(['2026-10-26', '2026-11-25'])
        ->and([$next->start->toDateString(), $next->end->toDateString()])->toBe(['2026-12-26', '2027-01-25']);
});

it('rejects an invalid anchor day', function () {
    expect(fn () => cycleRule(CycleType::Payday, 32))->toThrow(InvalidArgumentException::class)
        ->and(fn () => cycleRule(CycleType::Custom, null))->toThrow(InvalidArgumentException::class);
});
<?php

use App\Domain\Finance\Cycles\Actions\ChangeFinancialCycleAction;
use App\Domain\Finance\Reports\Services\ReportRangeService;
use App\Domain\Finance\Reports\Services\ReportService;
use App\Enums\AccountType;
use App\Enums\CycleType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->s = seedReportScenario($this->user);

    $this->build = fn (array $input = ['range' => 'period']) => app(ReportService::class)->build(
        $this->user,
        app(ReportRangeService::class)->resolve($this->user, $input),
    );

    $this->report = ($this->build)();
});

it('reports income, expense and adjustment separately', function () {
    expect($this->report['overview'])->toMatchArray([
        'income' => 500_000,
        'expense' => 50_000,        // Bensin 25.000 dibatalkan, Bensin November di luar rentang
        'net_cash_flow' => 450_000,
        'adjustment' => -10_000,
    ]);
});

it('reports the financial position at the end of the range', function () {
    expect($this->report['overview']['position'])->toBe([
        'liquid' => 6_360_000,
        'receivables' => 60_000,
        'payables' => 200_000,
        'net_position' => 6_220_000,
        'protected' => 200_000,
        'available' => 6_160_000,
    ]);
});

it('reconciles the opening balance plus movements to the closing balance', function () {
    $rec = $this->report['reconciliation'];
    $lines = collect($rec['lines'])->pluck('amount', 'key');

    expect($rec['opening'])->toBe(5_780_000)
        ->and($rec['closing'])->toBe(6_360_000)
        ->and($rec['reconciled'])->toBeTrue()
        ->and($lines->all())->toBe([
            'income' => 500_000,
            'expense' => -50_000,
            'adjustment' => -10_000,
            'loan_disbursement' => -100_000,
            'loan_repayment' => 40_000,
            'borrowing' => 300_000,
            'borrowing_repayment' => -100_000,
        ]);   // transfer antar rekening tidak muncul karena nol
});

it('breaks down balances per account and the total matches the closing liquid', function () {
    $items = collect($this->report['accounts']['items'])->keyBy('name');

    expect($items['BCA'])->toMatchArray(['opening' => 4_930_000, 'inflow' => 540_000, 'outflow' => 300_000, 'closing' => 5_170_000])
        ->and($items['ShopeePay'])->toMatchArray(['opening' => 500_000, 'inflow' => 500_000, 'outflow' => 100_000, 'closing' => 900_000])
        ->and($items['Cash'])->toMatchArray(['opening' => 350_000, 'inflow' => 0, 'outflow' => 60_000, 'closing' => 290_000])
        ->and($this->report['accounts']['totals']['closing'])->toBe($this->report['overview']['position']['liquid']);
});

it('breaks down spending and income by category and ignores cancelled ones', function () {
    $expense = $this->report['categories']['expense'];
    $income = $this->report['categories']['income'];

    expect($expense['total'])->toBe(50_000)
        ->and($expense['items'])->toHaveCount(1)
        ->and($expense['items'][0])->toMatchArray(['name' => 'Makan', 'amount' => 50_000, 'share' => 100])
        ->and($income['items'][0])->toMatchArray(['name' => 'Gaji', 'amount' => 500_000]);
});

it('reports loan activity without counting cancelled movements', function () {
    $loans = $this->report['loans'];

    expect($loans['receivables'])->toBe(60_000)
        ->and($loans['payables'])->toBe(200_000)
        ->and($loans['activity'])->toBe(['given' => 100_000, 'received' => 40_000, 'borrowed' => 300_000, 'paid' => 100_000])
        ->and($loans['loans'])->toHaveCount(2)
        ->and($loans['overdue_count'])->toBe(0);
});

it('reports the savings fund', function () {
    $fund = $this->report['savings']['funds'][0];

    expect($fund)->toMatchArray(['name' => 'Dana Aman', 'balance' => 200_000, 'contributed' => 200_000, 'used' => 0])
        ->and($this->report['savings']['totals']['balance'])->toBe(200_000);
});

it('includes the budget only for ranges that match a financial period', function () {
    $budget = $this->report['budget'];
    $items = collect($budget['items'])->keyBy('category_name');

    expect($items['Makan'])->toMatchArray(['budget' => 200_000, 'used' => 50_000])
        ->and($items['Bensin'])->toMatchArray(['budget' => 100_000, 'used' => 0]);   // 25.000 sudah dibatalkan

    expect(($this->build)(['range' => 'custom', 'from' => '2026-12-01', 'to' => '2026-12-31'])['budget'])->toBeNull();
});

it('builds a six-period trend ending with the current period', function () {
    $trend = $this->report['trend'];

    expect($trend)->toHaveCount(6)
        ->and($trend[5])->toMatchArray(['start' => '2026-12-01', 'income' => 500_000, 'expense' => 50_000, 'net' => 450_000])
        ->and($trend[4])->toMatchArray(['start' => '2026-11-01', 'income' => 0, 'expense' => 70_000]);
});

it('supports previous period, this month and last month', function () {
    expect(($this->build)(['range' => 'previous_period'])['overview'])->toMatchArray(['income' => 0, 'expense' => 70_000])
        ->and(($this->build)(['range' => 'last_month'])['overview']['expense'])->toBe(70_000)
        ->and(($this->build)(['range' => 'month'])['overview']['expense'])->toBe(50_000);
});

it('keeps a past report unchanged when the cycle setting changes (AC-24)', function () {
    $before = ($this->build)(['range' => 'custom', 'from' => '2026-11-01', 'to' => '2026-11-30'])['overview'];

    app(ChangeFinancialCycleAction::class)->execute($this->user, CycleType::Payday, 26, '2026-12-01', null, true);

    $after = ($this->build)(['range' => 'custom', 'from' => '2026-11-01', 'to' => '2026-11-30'])['overview'];

    expect($after)->toBe($before)
        ->and($after['expense'])->toBe(70_000);
});

it('never includes another user\'s data', function () {
    $other = User::factory()->create();
    makeAccount($other, 'Theirs', AccountType::Bank, 9_000_000);

    expect(($this->build)()['overview']['position']['liquid'])->toBe(6_360_000);
});
<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Cycles\Actions\ChangeFinancialCycleAction;
use App\Domain\Finance\Cycles\Exceptions\CycleChangeNeedsConfirmationException;
use App\Domain\Finance\Cycles\Exceptions\InvalidCycleChangeException;
use App\Domain\Finance\Ledger\Actions\ReverseTransactionAction;
use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
use App\Domain\Finance\Transactions\Actions\RecordIncomeAction;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Enums\CycleType;
use App\Models\FinancialPeriod;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00:00'));

    $this->user = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($this->user);

    $this->bca = makeAccount($this->user, 'BCA', AccountType::Bank, 5_000_000);
    $this->salary = categoryNamed($this->user, 'Gaji', CategoryType::Income);
    $this->fuel = categoryNamed($this->user, 'Bensin', CategoryType::Expense);

    $this->spend = fn (string $date, int $amount = 10_000) => app(RecordExpenseAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
        'amount' => $amount,
        'transaction_date' => $date,
    ]);

    $this->earn = fn (string $date, int $amount = 100_000) => app(RecordIncomeAction::class)->execute($this->user, [
        'to_account_id' => $this->bca->id,
        'category_id' => $this->salary->id,
        'amount' => $amount,
        'transaction_date' => $date,
    ]);

    $this->change = fn (CycleType $type, ?int $anchor, string $effective, bool $confirm = false) => app(ChangeFinancialCycleAction::class)
        ->execute($this->user, $type, $anchor, $effective, null, $confirm);
});

it('assigns a period using the default calendar cycle', function () {
    $tx = ($this->spend)('2026-12-05');
    $period = FinancialPeriod::findOrFail($tx->financial_period_id);

    expect($period->start_date->toDateString())->toBe('2026-12-01')
        ->and($period->end_date->toDateString())->toBe('2026-12-31');
});

it('reuses a single period row for transactions in the same period', function () {
    $a = ($this->spend)('2026-12-05');
    $b = ($this->spend)('2026-12-09');

    expect($a->financial_period_id)->toBe($b->financial_period_id)
        ->and(FinancialPeriod::count())->toBe(1);
});

it('splits 25 and 26 into different periods on a payday cycle (AC-18)', function () {
    ($this->change)(CycleType::Payday, 26, '2026-12-01', true);
    $this->travelTo(CarbonImmutable::parse('2026-12-27 10:00:00'));

    $before = ($this->spend)('2026-12-25');
    $after = ($this->spend)('2026-12-26');

    $periodBefore = FinancialPeriod::find($before->financial_period_id);
    $periodAfter = FinancialPeriod::find($after->financial_period_id);

    expect($periodBefore->id)->not->toBe($periodAfter->id)
        ->and($periodBefore->end_date->toDateString())->toBe('2026-12-25')
        ->and($periodAfter->start_date->toDateString())->toBe('2026-12-26')
        ->and($periodAfter->end_date->toDateString())->toBe('2027-01-25');
});

it('keeps history intact when the cycle changes with a later effective date (AC-20)', function () {
    $old = ($this->spend)('2026-12-05');
    $oldPeriodId = $old->financial_period_id;

    ($this->change)(CycleType::Payday, 26, '2026-12-26', true);

    // periode lama hanya dipotong batas akhirnya, transaksinya tidak berpindah
    $oldPeriod = FinancialPeriod::find($oldPeriodId);
    expect($old->fresh()->financial_period_id)->toBe($oldPeriodId)
        ->and($oldPeriod->start_date->toDateString())->toBe('2026-12-01')
        ->and($oldPeriod->end_date->toDateString())->toBe('2026-12-25');

    $this->travelTo(CarbonImmutable::parse('2026-12-27 10:00:00'));
    $new = ($this->earn)('2026-12-27');
    $newPeriod = FinancialPeriod::find($new->financial_period_id);

    expect($newPeriod->id)->not->toBe($oldPeriodId)
        ->and($newPeriod->start_date->toDateString())->toBe('2026-12-26');
});

it('requires confirmation when the change touches the current period', function () {
    expect(fn () => ($this->change)(CycleType::Payday, 26, '2026-12-26'))
        ->toThrow(CycleChangeNeedsConfirmationException::class);

    // Berlaku mulai periode berikutnya: tidak menyentuh periode berjalan
    expect(fn () => ($this->change)(CycleType::Payday, 26, '2027-01-01'))->not->toThrow(Throwable::class);
});

it('rejects an effective date before the current period', function () {
    expect(fn () => ($this->change)(CycleType::Payday, 26, '2026-11-30', true))
        ->toThrow(InvalidCycleChangeException::class);
});

it('moves only transactions on or after the effective date', function () {
    $early = ($this->spend)('2026-12-05');
    $earlyPeriodId = $early->financial_period_id;
    $opening = Transaction::where('to_account_id', $this->bca->id)->firstOrFail(); // dated 2026-12-11

    ($this->change)(CycleType::Payday, 26, '2026-12-11', true);

    $earlyPeriod = FinancialPeriod::find($earlyPeriodId);
    $openingPeriod = FinancialPeriod::find($opening->fresh()->financial_period_id);

    expect($early->fresh()->financial_period_id)->toBe($earlyPeriodId)
        ->and($earlyPeriod->end_date->toDateString())->toBe('2026-12-10')
        ->and($openingPeriod->id)->not->toBe($earlyPeriodId)
        ->and($openingPeriod->start_date->toDateString())->toBe('2026-12-11')
        ->and($openingPeriod->end_date->toDateString())->toBe('2026-12-25');
});

it('gives a reversal the period of its own date', function () {
    $income = ($this->earn)('2026-12-05');

    $this->travelTo(CarbonImmutable::parse('2027-01-15 09:00:00'));
    $reversal = app(ReverseTransactionAction::class)->execute($income);

    $reversalPeriod = FinancialPeriod::find($reversal->financial_period_id);
    $originalPeriod = FinancialPeriod::find($income->financial_period_id);

    expect($reversalPeriod->start_date->toDateString())->toBe('2027-01-01')
        ->and($originalPeriod->start_date->toDateString())->toBe('2026-12-01');
});
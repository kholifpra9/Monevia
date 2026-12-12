<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Budgets\Actions\UpdateBudgetPlanAction;
use App\Domain\Finance\Budgets\Exceptions\InvalidBudgetException;
use App\Domain\Finance\Budgets\Services\BudgetAlertService;
use App\Domain\Finance\Budgets\Services\BudgetProgressService;
use App\Domain\Finance\Budgets\Services\BudgetSnapshotService;
use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Domain\Finance\Ledger\Actions\ReverseTransactionAction;
use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
use App\Domain\Finance\Transactions\Actions\RecordIncomeAction;
use App\Domain\Finance\Transactions\Actions\TransferMoneyAction;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00:00'));

    $this->user = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($this->user);

    $this->bca = makeAccount($this->user, 'BCA', AccountType::Bank, 5_000_000);
    $this->shopee = makeAccount($this->user, 'ShopeePay', AccountType::EWallet, 500_000);

    $this->fuel = categoryNamed($this->user, 'Bensin', CategoryType::Expense);
    $this->food = categoryNamed($this->user, 'Makan', CategoryType::Expense);
    $this->salary = categoryNamed($this->user, 'Gaji', CategoryType::Income);

    $this->periods = app(FinancialPeriodService::class);

    // $amounts: [category_id => nominal]
    $this->setBudget = fn (array $amounts, string $applyTo = 'current') => app(UpdateBudgetPlanAction::class)->execute(
        $this->user,
        collect($amounts)->map(fn ($amount, $id) => ['category_id' => $id, 'amount' => $amount])->values()->all(),
        $applyTo,
    );

    $this->progress = fn (string $date = '2026-12-11') => app(BudgetProgressService::class)
        ->forPeriod($this->user, $this->periods->resolve($this->user, $date));

    $this->item = fn (array $result, string $categoryId) => collect($result['items'])->firstWhere('category_id', $categoryId);

    $this->spend = fn (int $amount, ?string $date = null) => app(RecordExpenseAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
        'amount' => $amount,
        'transaction_date' => $date ?? now()->toDateString(),
    ]);
});

it('creates a budget for the current period (AC-09)', function () {
    ($this->setBudget)([$this->fuel->id => 100_000]);

    $item = ($this->item)(($this->progress)(), $this->fuel->id);

    expect($item)->toMatchArray(['budget' => 100_000, 'used' => 0, 'remaining' => 100_000, 'progress' => 0]);
});

it('tracks expenses automatically (AC-10)', function () {
    ($this->setBudget)([$this->fuel->id => 100_000]);

    ($this->spend)(25_000);
    expect(($this->item)(($this->progress)(), $this->fuel->id))
        ->toMatchArray(['used' => 25_000, 'remaining' => 75_000, 'progress' => 25]);

    ($this->spend)(30_000);
    expect(($this->item)(($this->progress)(), $this->fuel->id))
        ->toMatchArray(['used' => 55_000, 'remaining' => 45_000, 'progress' => 55]);
});

it('shows overbudget without blocking the expense (AC-11)', function () {
    ($this->setBudget)([$this->fuel->id => 100_000]);

    ($this->spend)(125_000);

    expect(($this->item)(($this->progress)(), $this->fuel->id))
        ->toMatchArray(['used' => 125_000, 'remaining' => -25_000, 'overbudget' => 25_000, 'progress' => 125]);
});

it('builds the overbudget notification message', function () {
    ($this->setBudget)([$this->fuel->id => 100_000]);
    $alerts = app(BudgetAlertService::class);

    $within = ($this->spend)(60_000);
    expect($alerts->overbudgetMessage($this->user, $within))->toBeNull();

    $over = ($this->spend)(65_000);
    expect($alerts->overbudgetMessage($this->user, $over))
        ->toBe('Pengeluaran Bensin sudah melewati anggaran sebesar Rp25.000.');
});

it('ignores income and transfers', function () {
    ($this->setBudget)([$this->fuel->id => 100_000]);

    app(RecordIncomeAction::class)->execute($this->user, [
        'to_account_id' => $this->bca->id,
        'category_id' => $this->salary->id,
        'amount' => 300_000,
    ]);
    app(TransferMoneyAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'to_account_id' => $this->shopee->id,
        'amount' => 200_000,
    ]);

    $result = ($this->progress)();

    expect($result['totals']['used'])->toBe(0);
});

it('corrects the budget when an expense is reversed, even from a later period', function () {
    ($this->setBudget)([$this->fuel->id => 100_000]);
    $expense = ($this->spend)(25_000, '2026-12-05');

    expect(($this->item)(($this->progress)(), $this->fuel->id)['used'])->toBe(25_000);

    $this->travelTo(CarbonImmutable::parse('2027-01-15 09:00:00'));
    app(ReverseTransactionAction::class)->execute($expense);

    expect(($this->item)(($this->progress)('2026-12-11'), $this->fuel->id)['used'])->toBe(0);
});

it('applies a change only to the current period when asked', function () {
    ($this->setBudget)([$this->fuel->id => 100_000]);
    ($this->setBudget)([$this->fuel->id => 150_000], 'current');

    expect(($this->item)(($this->progress)(), $this->fuel->id)['budget'])->toBe(150_000);
});

it('applies a change starting next period without touching the current one', function () {
    ($this->setBudget)([$this->fuel->id => 100_000]);
    ($this->setBudget)([$this->fuel->id => 200_000], 'next');

    expect(($this->item)(($this->progress)(), $this->fuel->id)['budget'])->toBe(100_000);

    $this->travelTo(CarbonImmutable::parse('2027-01-05 10:00:00'));
    $january = $this->periods->resolve($this->user, '2027-01-05');
    app(BudgetSnapshotService::class)->ensureFor($this->user, $january);

    expect(($this->item)(($this->progress)('2027-01-05'), $this->fuel->id)['budget'])->toBe(200_000)
        // snapshot Desember tidak berubah
        ->and(($this->item)(($this->progress)('2026-12-11'), $this->fuel->id)['budget'])->toBe(100_000);
});

it('freezes an empty snapshot when the very first budget starts next period', function () {
    ($this->setBudget)([$this->fuel->id => 100_000], 'next');

    expect(($this->progress)()['has_budget'])->toBeFalse();

    $this->travelTo(CarbonImmutable::parse('2027-01-05 10:00:00'));
    $january = $this->periods->resolve($this->user, '2027-01-05');
    app(BudgetSnapshotService::class)->ensureFor($this->user, $january);

    expect(($this->progress)('2027-01-05')['has_budget'])->toBeTrue();
});

it('removes a category from the budget when it is left out', function () {
    ($this->setBudget)([$this->fuel->id => 100_000, $this->food->id => 50_000]);
    ($this->setBudget)([$this->fuel->id => 100_000]);

    expect(($this->progress)()['items'])->toHaveCount(1);
});

it('only accepts the user\'s own active expense categories', function () {
    expect(fn () => ($this->setBudget)([$this->salary->id => 100_000]))
        ->toThrow(InvalidBudgetException::class);

    $other = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($other);
    $foreign = categoryNamed($other, 'Bensin', CategoryType::Expense);

    expect(fn () => ($this->setBudget)([$foreign->id => 100_000]))
        ->toThrow(InvalidBudgetException::class);
});
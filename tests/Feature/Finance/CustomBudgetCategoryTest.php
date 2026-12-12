<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Budgets\Actions\AddBudgetCategoryAction;
use App\Domain\Finance\Budgets\Actions\UpdateBudgetPlanAction;
use App\Domain\Finance\Budgets\Services\BudgetProgressService;
use App\Domain\Finance\Budgets\Services\BudgetSnapshotService;
use App\Domain\Finance\Categories\Exceptions\DuplicateCategoryException;
use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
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
    $this->fuel = categoryNamed($this->user, 'Bensin', CategoryType::Expense);

    $this->periods = app(FinancialPeriodService::class);

    $this->add = fn (string $name, int $amount, string $applyTo = 'current') => app(AddBudgetCategoryAction::class)
        ->execute($this->user, $name, $amount, $applyTo);

    $this->progress = fn (string $date = '2026-12-11') => app(BudgetProgressService::class)
        ->forPeriod($this->user, $this->periods->resolve($this->user, $date));

    $this->item = fn (array $result, string $categoryId) => collect($result['items'])->firstWhere('category_id', $categoryId);
});

it('creates a custom category and budgets it in one step', function () {
    $category = ($this->add)('Jajan Anak', 300_000);

    expect(($this->item)(($this->progress)(), $category->id))
        ->toMatchArray(['category_name' => 'Jajan Anak', 'budget' => 300_000, 'used' => 0]);
});

it('tracks expenses on the custom category', function () {
    $category = ($this->add)('Jajan Anak', 300_000);

    app(RecordExpenseAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'category_id' => $category->id,
        'amount' => 40_000,
    ]);

    expect(($this->item)(($this->progress)(), $category->id))
        ->toMatchArray(['used' => 40_000, 'remaining' => 260_000, 'progress' => 13]);
});

it('starts next period when asked', function () {
    $category = ($this->add)('Jajan Anak', 300_000, 'next');

    expect(($this->item)(($this->progress)(), $category->id))->toBeNull();

    $this->travelTo(CarbonImmutable::parse('2027-01-05 10:00:00'));
    app(BudgetSnapshotService::class)->ensureFor($this->user, $this->periods->resolve($this->user, '2027-01-05'));

    expect(($this->item)(($this->progress)('2027-01-05'), $category->id)['budget'])->toBe(300_000);
});

it('does not push pending next-period changes into the current period', function () {
    $setBudget = fn (array $amounts, string $applyTo) => app(UpdateBudgetPlanAction::class)->execute(
        $this->user,
        collect($amounts)->map(fn ($amount, $id) => ['category_id' => $id, 'amount' => $amount])->values()->all(),
        $applyTo,
    );

    $setBudget([$this->fuel->id => 100_000], 'current');
    $setBudget([$this->fuel->id => 200_000], 'next');   // tertunda untuk periode depan

    ($this->add)('Jajan Anak', 50_000, 'current');

    $result = ($this->progress)();

    expect(($this->item)($result, $this->fuel->id)['budget'])->toBe(100_000)
        ->and($result['items'])->toHaveCount(2);
});

it('only creates the category when the amount is zero', function () {
    ($this->add)('Jajan Anak', 0);

    expect(($this->progress)()['has_budget'])->toBeFalse();
});

it('rejects a duplicate name', function () {
    ($this->add)('Jajan Anak', 100_000);

    expect(fn () => ($this->add)('jajan anak', 100_000))->toThrow(DuplicateCategoryException::class);
});
<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00:00'));

    $this->user = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($this->user);

    $this->bca = makeAccount($this->user, 'BCA', AccountType::Bank, 5_000_000);
    $this->fuel = categoryNamed($this->user, 'Bensin', CategoryType::Expense);
    $this->salary = categoryNamed($this->user, 'Gaji', CategoryType::Income);
});

it('redirects guests to login', function () {
    $this->get('/budgets')->assertRedirect('/login');
});

it('renders the budget page with the expense categories', function () {
    $this->actingAs($this->user)->get('/budgets')
        ->assertInertia(fn (Assert $page) => $page
            ->component('budgets/index')
            ->has('categories', 9)
            ->where('progress.has_budget', false)
            ->where('selected_period.key', 'current')
        );
});

it('saves a budget and shows its progress', function () {
    $this->actingAs($this->user)->put('/budgets', [
        'apply_to' => 'current',
        'items' => [['category_id' => $this->fuel->id, 'amount' => 100_000]],
    ])->assertRedirect('/budgets');

    $this->actingAs($this->user)->get('/budgets')
        ->assertInertia(fn (Assert $page) => $page
            ->where('progress.has_budget', true)
            ->where('progress.items.0.budget', 100_000)
        );
});

it('rejects an income category and an invalid apply_to', function () {
    $this->actingAs($this->user)->put('/budgets', [
        'apply_to' => 'current',
        'items' => [['category_id' => $this->salary->id, 'amount' => 100_000]],
    ])->assertSessionHasErrors('items.0.category_id');

    $this->actingAs($this->user)->put('/budgets', [
        'apply_to' => 'whenever',
        'items' => [],
    ])->assertSessionHasErrors('apply_to');
});

it('flashes a warning when an expense exceeds its budget (AC-11)', function () {
    $this->actingAs($this->user)->put('/budgets', [
        'apply_to' => 'current',
        'items' => [['category_id' => $this->fuel->id, 'amount' => 100_000]],
    ]);

    $this->actingAs($this->user)->post('/transactions', [
        'type' => 'expense',
        'amount' => 125_000,
        'transaction_date' => '2026-12-11',
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
    ])
        ->assertRedirect('/transactions')
        ->assertSessionHas('warning', 'Pengeluaran Bensin sudah melewati anggaran sebesar Rp25.000.');
});

it('adds a custom budget category and exposes it in the expense form', function () {
    $this->actingAs($this->user)->post('/budgets/categories', [
        'name' => 'Jajan Anak',
        'amount' => 300_000,
        'apply_to' => 'current',
    ])->assertRedirect('/budgets');

    $this->actingAs($this->user)->get('/budgets')
        ->assertInertia(fn (Assert $page) => $page
            ->has('categories', 10)
            ->where('progress.has_budget', true)
        );

    $this->actingAs($this->user)->get('/transactions/create')
        ->assertInertia(fn (Assert $page) => $page->has('categories.expense', 10));
});

it('shows a validation error for a duplicate category name', function () {
    $this->actingAs($this->user)->post('/budgets/categories', [
        'name' => 'bensin',
        'amount' => 100_000,
        'apply_to' => 'current',
    ])->assertSessionHasErrors('name');
});
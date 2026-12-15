<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
use App\Domain\Finance\Transactions\Actions\RecordIncomeAction;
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
});

it('redirects guests to login', function () {
    $this->get("/accounts/{$this->bca->id}")->assertRedirect('/login');
});

it('shows the balance, totals and history of the account', function () {
    app(RecordIncomeAction::class)->execute($this->user, [
        'to_account_id' => $this->bca->id,
        'category_id' => categoryNamed($this->user, 'Gaji', CategoryType::Income)->id,
        'amount' => 300_000,
    ]);
    app(RecordExpenseAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'category_id' => categoryNamed($this->user, 'Bensin', CategoryType::Expense)->id,
        'amount' => 20_000,
    ]);

    $this->actingAs($this->user)->get("/accounts/{$this->bca->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('accounts/show')
            ->where('account.balance', 5_280_000)
            ->where('account.total_income', 300_000)     // saldo awal tidak dihitung pemasukan
            ->where('account.total_expense', 20_000)
            ->has('transactions.data', 3)
        );
});

it('records an adjustment and lists it in the history', function () {
    $this->travelTo(now()->addMinute());

    $this->actingAs($this->user)->post("/accounts/{$this->bca->id}/adjustments", [    
        'current_balance' => 5_000_000,
        'actual_balance' => 4_900_000,
        'reason' => 'Lupa catat jajan',
    ])->assertRedirect("/accounts/{$this->bca->id}");

    $this->actingAs($this->user)->get("/accounts/{$this->bca->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('account.balance', 4_900_000)
            ->where('transactions.data.0.type', 'adjustment')
            ->where('transactions.data.0.description', 'Lupa catat jajan')
            ->has('transactions.data', 2)
        );
});

it('validates the adjustment form', function () {
    $this->actingAs($this->user)->post("/accounts/{$this->bca->id}/adjustments", [
        'current_balance' => 5_000_000,
        'actual_balance' => -5,
        'reason' => '',
    ])->assertSessionHasErrors(['actual_balance', 'reason']);
});

it('rejects a stale balance and no difference', function () {
    $this->actingAs($this->user)->post("/accounts/{$this->bca->id}/adjustments", [
        'current_balance' => 4_999_999,
        'actual_balance' => 4_000_000,
        'reason' => 'Koreksi',
    ])->assertSessionHasErrors('form');

    $this->actingAs($this->user)->post("/accounts/{$this->bca->id}/adjustments", [
        'current_balance' => 5_000_000,
        'actual_balance' => 5_000_000,
        'reason' => 'Koreksi',
    ])->assertSessionHasErrors('actual_balance');
});

it('returns 404 for another user\'s account (AC-21)', function () {
    $other = User::factory()->create();

    $this->actingAs($other)->get("/accounts/{$this->bca->id}")->assertNotFound();
    $this->actingAs($other)->post("/accounts/{$this->bca->id}/adjustments", [
        'current_balance' => 5_000_000,
        'actual_balance' => 4_000_000,
        'reason' => 'Koreksi',
    ])->assertNotFound();
});
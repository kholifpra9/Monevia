<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Savings\Actions\CreateSavingsFundAction;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Models\SavingsFund;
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

    $this->fund = app(CreateSavingsFundAction::class)
        ->execute($this->user, 'Dana Aman', 2_000_000, 500_000, null, $this->bca->id, 2_000_000);
});

it('redirects guests to login', function () {
    $this->get('/savings')->assertRedirect('/login');
});

it('lists funds and totals', function () {
    $this->actingAs($this->user)->get('/savings')
        ->assertInertia(fn (Assert $page) => $page
            ->component('savings/index')
            ->has('funds', 1)
            ->where('totals.liquid', 5_000_000)
            ->where('totals.protected', 2_000_000)
            ->where('totals.available', 3_000_000)
        );
});

it('creates a fund with an initial reserved amount', function () {
    $this->actingAs($this->user)->post('/savings', [
        'name' => 'Dana Liburan',
        'target_amount' => 3_000_000,
        'monthly_contribution_target' => 250_000,
        'initial_amount' => 100_000,
        'initial_account_id' => $this->bca->id,
    ])->assertRedirect();

    $fund = SavingsFund::where('name', 'Dana Liburan')->firstOrFail();

    expect(app(ProtectedFundService::class)->fundBalanceOnAccount($fund, $this->bca->id))->toBe(100_000);
});

it('validates the fund form', function () {
    $this->actingAs($this->user)->post('/savings', ['name' => 'dana aman'])
        ->assertSessionHasErrors('name');

    $this->actingAs($this->user)->post('/savings', ['name' => 'Baru', 'initial_amount' => 1000])
        ->assertSessionHasErrors('initial_account_id');
});

it('allocates and releases through the fund page', function () {
    $this->actingAs($this->user)->post("/savings/{$this->fund->id}/allocate", [
        'account_id' => $this->bca->id,
        'amount' => 200_000,
    ])->assertRedirect("/savings/{$this->fund->id}");

    $this->actingAs($this->user)->post("/savings/{$this->fund->id}/release", [
        'account_id' => $this->bca->id,
        'amount' => 50_000,
    ])->assertRedirect("/savings/{$this->fund->id}");

    $this->actingAs($this->user)->get("/savings/{$this->fund->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('savings/show')
            ->where('fund.balance', 2_150_000)
            ->has('entries.data', 3)
        );
});

it('shows an error when allocating more than the free balance', function () {
    $this->actingAs($this->user)->post("/savings/{$this->fund->id}/allocate", [
        'account_id' => $this->bca->id,
        'amount' => 3_000_001,
    ])->assertSessionHasErrors('amount');
});

it('returns 404 for another user\'s fund (AC-21)', function () {
    $other = User::factory()->create();

    $this->actingAs($other)->get("/savings/{$this->fund->id}")->assertNotFound();
    $this->actingAs($other)->post("/savings/{$this->fund->id}/release", [
        'account_id' => $this->bca->id,
        'amount' => 1,
    ])->assertNotFound();
});

it('exposes availability and funds to the transaction form', function () {
    $this->actingAs($this->user)->get('/transactions/create')
        ->assertInertia(fn (Assert $page) => $page
            ->where('accounts.0.protected', 2_000_000)
            ->where('accounts.0.available', 3_000_000)
            ->has('funds', 1)
        );
});

it('records an expense that uses the fund', function () {
    $this->actingAs($this->user)->post('/transactions', [
        'type' => 'expense',
        'amount' => 150_000,
        'transaction_date' => '2026-12-11',
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
        'protected_fund_id' => $this->fund->id,
        'protected_amount' => 150_000,
    ])->assertRedirect('/transactions');

    expect(app(ProtectedFundService::class)->fundBalanceOnAccount($this->fund, $this->bca->id))->toBe(1_850_000);
});

it('shows protected funds and available balance on the dashboard', function () {
    $this->actingAs($this->user)->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('overview.liquid_balance', 5_000_000)
            ->where('overview.protected_funds', 2_000_000)
            ->where('overview.available_balance', 3_000_000)
        );
});
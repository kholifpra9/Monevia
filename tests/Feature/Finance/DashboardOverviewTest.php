<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Dashboard\Services\DashboardOverviewService;
use App\Domain\Finance\Ledger\Actions\ReverseTransactionAction;
use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
use App\Domain\Finance\Transactions\Actions\RecordIncomeAction;
use App\Domain\Finance\Transactions\Actions\TransferMoneyAction;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($this->user);

    $this->bca = makeAccount($this->user, 'BCA', AccountType::Bank, 5_000_000);
    $this->shopee = makeAccount($this->user, 'ShopeePay', AccountType::EWallet, 500_000);
    $this->gopay = makeAccount($this->user, 'GoPay', AccountType::EWallet, 150_000);
    $this->cash = makeAccount($this->user, 'Cash', AccountType::Cash, 350_000);

    $this->salary = categoryNamed($this->user, 'Gaji', CategoryType::Income);
    $this->fuel = categoryNamed($this->user, 'Bensin', CategoryType::Expense);

    $this->from = CarbonImmutable::now()->startOfMonth();
    $this->to = $this->from->endOfMonth();

    $this->overview = fn () => app(DashboardOverviewService::class)
        ->build($this->user, $this->from, $this->to);
});

it('sums liquid balance and cash balance', function () {
    $result = ($this->overview)();

    expect($result['liquid_balance'])->toBe(6_000_000)
        ->and($result['cash_balance'])->toBe(350_000)
        ->and($result['primary_account']['name'])->toBe('BCA')
        ->and($result['accounts'])->toHaveCount(4);
});

it('does not count opening balances as income', function () {
    $result = ($this->overview)();

    expect($result['period']['income'])->toBe(0)
        ->and($result['period']['expense'])->toBe(0);
});

it('counts income and expense in the period and ignores transfers', function () {
    app(RecordIncomeAction::class)->execute($this->user, [
        'to_account_id' => $this->bca->id,
        'category_id' => $this->salary->id,
        'amount' => 500_000,
    ]);
    app(RecordExpenseAction::class)->execute($this->user, [
        'from_account_id' => $this->gopay->id,
        'category_id' => $this->fuel->id,
        'amount' => 25_000,
    ]);
    app(TransferMoneyAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'to_account_id' => $this->shopee->id,
        'amount' => 200_000,
    ]);

    $result = ($this->overview)();

    expect($result['period']['income'])->toBe(500_000)
        ->and($result['period']['expense'])->toBe(25_000)
        ->and($result['period']['net'])->toBe(475_000)
        ->and($result['liquid_balance'])->toBe(6_475_000);
});

it('ignores transactions outside the period', function () {
    app(RecordIncomeAction::class)->execute($this->user, [
        'to_account_id' => $this->bca->id,
        'category_id' => $this->salary->id,
        'amount' => 700_000,
        'transaction_date' => $this->from->subMonths(2)->toDateString(),
    ]);

    $result = ($this->overview)();

    expect($result['period']['income'])->toBe(0)
        // saldo tetap bertambah: periode tidak me-reset saldo rekening
        ->and($result['liquid_balance'])->toBe(6_700_000);
});

it('nets out a reversed income', function () {
    $income = app(RecordIncomeAction::class)->execute($this->user, [
        'to_account_id' => $this->bca->id,
        'category_id' => $this->salary->id,
        'amount' => 500_000,
    ]);

    app(ReverseTransactionAction::class)->execute($income);

    $result = ($this->overview)();

    expect($result['period']['income'])->toBe(0)
        ->and($result['liquid_balance'])->toBe(6_000_000);
});

it('isolates data between users', function () {
    $other = User::factory()->create();
    makeAccount($other, 'Foreign', AccountType::Bank, 9_000_000);

    expect(($this->overview)()['liquid_balance'])->toBe(6_000_000);
});

it('renders the dashboard page', function () {
    $this->actingAs($this->user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('overview.liquid_balance', 6_000_000)
            ->has('overview.accounts', 4)
            ->has('recent_transactions', 4) // 4 transaksi saldo awal
        );
});
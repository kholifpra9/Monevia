<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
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
    $this->withoutExceptionHandling(); 
    
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00:00'));   // Jumat

    $this->user = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($this->user);

    $this->bca = makeAccount($this->user, 'BCA', AccountType::Bank, 5_000_000);      // saldo awal, 11 Des
    $this->shopee = makeAccount($this->user, 'ShopeePay', AccountType::EWallet, 500_000); // saldo awal, 11 Des

    $this->fuel = categoryNamed($this->user, 'Bensin', CategoryType::Expense);
    $this->food = categoryNamed($this->user, 'Makan', CategoryType::Expense);
    $this->salary = categoryNamed($this->user, 'Gaji', CategoryType::Income);

    $expense = fn ($category, int $amount, string $date, array $extra = []) => app(RecordExpenseAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'category_id' => $category->id,
        'amount' => $amount,
        'transaction_date' => $date,
        ...$extra,
    ]);

    $expense($this->fuel, 25_000, '2026-12-11', ['counterparty_name' => 'Pertamina', 'description' => 'Isi bensin']);
    $expense($this->food, 50_000, '2026-12-08', ['description' => 'Makan siang']);
    $expense($this->fuel, 70_000, '2026-11-20');

    app(RecordIncomeAction::class)->execute($this->user, [
        'to_account_id' => $this->bca->id,
        'category_id' => $this->salary->id,
        'amount' => 500_000,
        'transaction_date' => '2026-12-01',
    ]);

    app(TransferMoneyAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'to_account_id' => $this->shopee->id,
        'amount' => 200_000,
        'transaction_date' => '2026-12-10',
    ]);

    // Total 7 transaksi: 2 saldo awal, 3 pengeluaran, 1 pemasukan, 1 transfer
    $this->expectCount = function (string $query, int $count) {
        $this->actingAs($this->user)->get('/transactions'.$query)
            ->assertInertia(fn (Assert $page) => $page
                ->component('transactions/index')
                ->has('transactions.data', $count));
    };
});

it('filters by quick range, type, amount and text', function (string $query, int $count) {
    ($this->expectCount)($query, $count);
})->with([
    'no filter' => ['', 7],
    'today' => ['?range=today', 3],
    'this week (Mon-Sun)' => ['?range=week', 5],
    'current period' => ['?range=period', 6],
    'previous period' => ['?range=previous_period', 1],
    'custom range' => ['?range=custom&from=2026-11-15&to=2026-12-01', 2],
    'expense only' => ['?type=expense', 3],
    'transfer only' => ['?type=transfer', 1],
    'amount range' => ['?type=expense&min_amount=30000&max_amount=60000', 1],
    'exact amount' => ['?min_amount=500000&max_amount=500000', 2],
    'text in counterparty' => ['?q=pertamina', 1],
    'text is case insensitive' => ['?q=MAKAN', 1],
    'wildcards are literal' => ['?q=%25', 0],
]);

it('filters by account, matching both source and destination', function () {
    $this->actingAs($this->user)->get("/transactions?account_id={$this->shopee->id}")
        ->assertInertia(fn (Assert $page) => $page->has('transactions.data', 2)); // saldo awal + transfer masuk

    $this->actingAs($this->user)->get("/transactions?account_id={$this->bca->id}")
        ->assertInertia(fn (Assert $page) => $page->has('transactions.data', 6));
});

it('filters by category and combines filters', function () {
    $this->actingAs($this->user)->get("/transactions?category_id={$this->fuel->id}")
        ->assertInertia(fn (Assert $page) => $page->has('transactions.data', 2));

    $this->actingAs($this->user)->get("/transactions?category_id={$this->fuel->id}&range=previous_period")
        ->assertInertia(fn (Assert $page) => $page->has('transactions.data', 1));
});

it('echoes the filters and the resolved date range', function () {
    $this->actingAs($this->user)->get('/transactions?range=period&type=expense')
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.range', 'period')
            ->where('filters.type', 'expense')
            ->where('resolved_range.start', '2026-12-01')
            ->where('resolved_range.end', '2026-12-31')
            ->has('options.accounts', 2)
        );

    $this->actingAs($this->user)->get('/transactions')
        ->assertInertia(fn (Assert $page) => $page->where('resolved_range', null));
});

it('follows the payday cycle for period ranges', function () {
    $this->actingAs($this->user)->put('/settings/financial-cycle', [
        'cycle_type' => 'payday',
        'anchor_day' => 26,
        'effective_from' => '2026-12-01',
        'confirm' => true,
    ])->assertRedirect();

    // Periode berjalan menjadi 1–25 Des; transaksi 20 Nov masuk periode lalu (26 Nov–... bukan 1 Nov–30 Nov lagi)
    $this->actingAs($this->user)->get('/transactions?range=period')
        ->assertInertia(fn (Assert $page) => $page
            ->where('resolved_range.start', '2026-12-01')
            ->where('resolved_range.end', '2026-12-25'));
});

it('validates the filters', function (string $query, string $errorKey) {
    $this->actingAs($this->user)->get('/transactions'.$query)->assertSessionHasErrors($errorKey);
})->with([
    'custom without end date' => ['?range=custom&from=2026-12-01', 'to'],
    'end before start' => ['?range=custom&from=2026-12-10&to=2026-12-01', 'to'],
    'max below min' => ['?min_amount=500&max_amount=100', 'max_amount'],
    'unknown range' => ['?range=forever', 'range'],
    'unknown type' => ['?type=gift', 'type'],
]);

it('rejects another user\'s account or category in the filter', function () {
    $other = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($other);
    $theirs = makeAccount($other, 'Theirs', AccountType::Bank, 1_000_000);
    $theirCategory = categoryNamed($other, 'Bensin', CategoryType::Expense);

    $this->actingAs($this->user)->get("/transactions?account_id={$theirs->id}")
        ->assertSessionHasErrors('account_id');

    $this->actingAs($this->user)->get("/transactions?category_id={$theirCategory->id}")
        ->assertSessionHasErrors('category_id');
});

it('never returns another user\'s transactions', function () {
    $other = User::factory()->create();
    makeAccount($other, 'Theirs', AccountType::Bank, 1_000_000);

    ($this->expectCount)('', 7);
});
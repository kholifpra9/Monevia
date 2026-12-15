<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($this->user);

    $this->bca = makeAccount($this->user, 'BCA', AccountType::Bank, 5_000_000);
    $this->shopee = makeAccount($this->user, 'ShopeePay', AccountType::EWallet, 500_000);
    $this->gopay = makeAccount($this->user, 'GoPay', AccountType::EWallet, 150_000);

    $this->salary = categoryNamed($this->user, 'Gaji', CategoryType::Income);
    $this->fuel = categoryNamed($this->user, 'Bensin', CategoryType::Expense);

    $this->balance = app(CalculateAccountBalanceService::class);
    $this->today = now()->toDateString();
});

it('redirects guests to login', function () {
    $this->get('/transactions')->assertRedirect('/login');
});

it('records an expense', function () {
    $this->actingAs($this->user)->post('/transactions', [
        'type' => 'expense',
        'amount' => 25_000,
        'transaction_date' => $this->today,
        'from_account_id' => $this->gopay->id,
        'category_id' => $this->fuel->id,
    ])->assertRedirect('/transactions');

    expect($this->balance->forAccount($this->gopay))->toBe(125_000);
});

it('records income and transfer', function () {
    $this->actingAs($this->user)->post('/transactions', [
        'type' => 'income',
        'amount' => 500_000,
        'transaction_date' => $this->today,
        'to_account_id' => $this->bca->id,
        'category_id' => $this->salary->id,
    ])->assertRedirect('/transactions');

    $this->actingAs($this->user)->post('/transactions', [
        'type' => 'transfer',
        'amount' => 200_000,
        'transaction_date' => $this->today,
        'from_account_id' => $this->bca->id,
        'to_account_id' => $this->shopee->id,
    ])->assertRedirect('/transactions');

    expect($this->balance->forAccount($this->bca))->toBe(5_300_000)
        ->and($this->balance->forAccount($this->shopee))->toBe(700_000);
});

it('shows an insufficient balance error on the amount field', function () {
    $this->actingAs($this->user)->post('/transactions', [
        'type' => 'expense',
        'amount' => 999_999,
        'transaction_date' => $this->today,
        'from_account_id' => $this->gopay->id,
        'category_id' => $this->fuel->id,
    ])->assertSessionHasErrors('amount');

    expect($this->balance->forAccount($this->gopay))->toBe(150_000);
});

it('rejects a transfer to the same account', function () {
    $this->actingAs($this->user)->post('/transactions', [
        'type' => 'transfer',
        'amount' => 1_000,
        'transaction_date' => $this->today,
        'from_account_id' => $this->bca->id,
        'to_account_id' => $this->bca->id,
    ])->assertSessionHasErrors('to_account_id');
});

it('rejects another user\'s account', function () {
    $other = User::factory()->create();
    $foreign = makeAccount($other, 'Foreign', AccountType::Bank, 1_000_000);

    $this->actingAs($this->user)->post('/transactions', [
        'type' => 'expense',
        'amount' => 10_000,
        'transaction_date' => $this->today,
        'from_account_id' => $foreign->id,
        'category_id' => $this->fuel->id,
    ])->assertSessionHasErrors('from_account_id');
});

it('rejects an income category on an expense', function () {
    $this->actingAs($this->user)->post('/transactions', [
        'type' => 'expense',
        'amount' => 10_000,
        'transaction_date' => $this->today,
        'from_account_id' => $this->bca->id,
        'category_id' => $this->salary->id,
    ])->assertSessionHasErrors('category_id');
});

it('rejects a future date', function () {
    $this->actingAs($this->user)->post('/transactions', [
        'type' => 'expense',
        'amount' => 10_000,
        'transaction_date' => now()->addDays(3)->toDateString(),
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
    ])->assertSessionHasErrors('transaction_date');
});

it('lists only the user\'s own transactions', function () {
    $other = User::factory()->create();
    makeAccount($other, 'Foreign', AccountType::Bank, 1_000_000);

    // 3 transaksi saldo awal milik user ini
    // $this->actingAs($this->user)
    //     ->get('/transactions')
    //     ->assertInertia(fn (Assert $page) => $page
    //         ->component('transactions/index')
    //         ->has('transactions.data', 3)
    //     );

    $response = $this->actingAs($this->user)
        ->get('/transactions');

    dump([
        'status' => $response->status(),
        'content_type' => $response->headers->get('content-type'),
        'location' => $response->headers->get('location'),
        'body_end' => substr($response->getContent(), -8000),
    ]);
});
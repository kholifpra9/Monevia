<?php

use App\Enums\AccountType;
use App\Domain\Finance\Accounts\Actions\CreateAccountAction;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('redirects guests to login', function () {
    $this->get('/accounts')->assertRedirect('/login');
});

it('lists only the user\'s own accounts with the total balance', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $create = app(CreateAccountAction::class);
    $create->execute($user, ['name' => 'BCA', 'account_type' => AccountType::Bank, 'initial_balance' => 5_000_000]);
    $create->execute($user, ['name' => 'Cash', 'account_type' => AccountType::Cash, 'initial_balance' => 350_000]);
    $create->execute($other, ['name' => 'Rahasia', 'account_type' => AccountType::Bank, 'initial_balance' => 9_000_000]);

    $this->actingAs($user)
        ->get('/accounts')
        ->assertInertia(fn (Assert $page) => $page
            ->component('accounts/index')
            ->has('accounts', 2)
            ->where('total_balance', 5_350_000)
        );
});

it('creates an account with an opening balance', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/accounts', [
            'name' => 'BCA',
            'account_type' => 'bank',
            'initial_balance' => 5_000_000,
        ])
        ->assertRedirect('/accounts');

    $account = Account::where('user_id', $user->id)->firstOrFail();

    expect($account->is_primary)->toBeTrue()
        ->and(Transaction::where('to_account_id', $account->id)->count())->toBe(1);
});

it('validates the payload', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/accounts', ['name' => '', 'account_type' => 'crypto', 'initial_balance' => -1])
        ->assertSessionHasErrors(['name', 'account_type', 'initial_balance']);

    expect(Account::count())->toBe(0);
});

it('rejects a duplicate account name for the same user', function () {
    $user = User::factory()->create();
    app(CreateAccountAction::class)->execute($user, ['name' => 'BCA', 'account_type' => AccountType::Bank]);

    $this->actingAs($user)
        ->post('/accounts', ['name' => 'BCA', 'account_type' => 'bank'])
        ->assertSessionHasErrors('name');
});
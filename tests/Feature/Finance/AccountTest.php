<?php

use App\Domain\Finance\Accounts\Actions\CreateAccountAction;
use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Enums\AccountType;
use App\Enums\LedgerAccountClass;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\LedgerAccount;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->create = fn (array $data) => app(CreateAccountAction::class)->execute($this->user, $data);
    $this->balance = app(CalculateAccountBalanceService::class);
});

it('creates an account with an auditable opening balance', function () {
    $bca = ($this->create)([
        'name' => 'BCA',
        'account_type' => AccountType::Bank,
        'initial_balance' => 5_000_000,
    ]);

    expect($this->balance->forAccount($bca))->toBe(5_000_000);

    $tx = Transaction::where('to_account_id', $bca->id)->first();
    expect($tx->transaction_type)->toBe(TransactionType::OpeningBalance)
        ->and($tx->journalEntries)->toHaveCount(2);

    $equity = LedgerAccount::where('user_id', $this->user->id)
        ->where('account_class', LedgerAccountClass::Equity)->first();
    expect($this->balance->forLedgerAccount($equity))->toBe(5_000_000);
});

it('does not post an opening balance when the initial balance is zero', function () {
    $cash = ($this->create)(['name' => 'Cash', 'account_type' => AccountType::Cash]);

    expect(Transaction::count())->toBe(0)
        ->and($this->balance->forAccount($cash))->toBe(0);
});

it('marks the first account as primary automatically', function () {
    $first = ($this->create)(['name' => 'BCA', 'account_type' => AccountType::Bank]);
    $second = ($this->create)(['name' => 'GoPay', 'account_type' => AccountType::EWallet]);

    expect($first->is_primary)->toBeTrue()
        ->and($second->is_primary)->toBeFalse();
});

it('moves the primary flag when a new primary account is created', function () {
    $first = ($this->create)(['name' => 'BCA', 'account_type' => AccountType::Bank]);
    $second = ($this->create)([
        'name' => 'SeaBank',
        'account_type' => AccountType::Bank,
        'is_primary' => true,
    ]);

    expect($first->fresh()->is_primary)->toBeFalse()
        ->and($second->fresh()->is_primary)->toBeTrue();
});

it('assigns incrementing display order', function () {
    $a = ($this->create)(['name' => 'A', 'account_type' => AccountType::Bank]);
    $b = ($this->create)(['name' => 'B', 'account_type' => AccountType::Bank]);

    expect($b->display_order)->toBeGreaterThan($a->display_order);
});

it('reuses one opening balance equity ledger per user', function () {
    ($this->create)(['name' => 'BCA', 'account_type' => AccountType::Bank, 'initial_balance' => 1_000]);
    ($this->create)(['name' => 'Cash', 'account_type' => AccountType::Cash, 'initial_balance' => 2_000]);

    expect(LedgerAccount::where('user_id', $this->user->id)
        ->where('is_system', true)->count())->toBe(1);
});

it('seeds default categories idempotently', function () {
    $action = app(SeedDefaultCategoriesAction::class);

    $action->execute($this->user);
    $action->execute($this->user);

    expect(Category::where('user_id', $this->user->id)->count())->toBe(15);
});
<?php

use App\Domain\Finance\Accounts\Actions\CreateAccountAction;
use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
use App\Domain\Finance\Transactions\Actions\RecordIncomeAction;
use App\Domain\Finance\Transactions\Actions\TransferMoneyAction;
use App\Domain\Finance\Transactions\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Models\Account;
use App\Models\Category;
use App\Models\JournalEntry;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeAccount(User $user, string $name, AccountType $type, int $initial): Account
{
    return app(CreateAccountAction::class)->execute($user, [
        'name' => $name,
        'account_type' => $type,
        'initial_balance' => $initial,
    ]);
}

function categoryNamed(User $user, string $name, CategoryType $type): Category
{
    return Category::where('user_id', $user->id)
        ->where('name', $name)
        ->where('category_type', $type)
        ->firstOrFail();
}

beforeEach(function () {
    $this->user = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($this->user);

    $this->bca = makeAccount($this->user, 'BCA', AccountType::Bank, 5_000_000);
    $this->shopee = makeAccount($this->user, 'ShopeePay', AccountType::EWallet, 500_000);
    $this->gopay = makeAccount($this->user, 'GoPay', AccountType::EWallet, 150_000);

    $this->salary = categoryNamed($this->user, 'Gaji', CategoryType::Income);
    $this->fuel = categoryNamed($this->user, 'Bensin', CategoryType::Expense);

    $this->balance = app(CalculateAccountBalanceService::class);
    $this->income = app(RecordIncomeAction::class);
    $this->expense = app(RecordExpenseAction::class);
    $this->transfer = app(TransferMoneyAction::class);
});

it('records income into the destination account (AC-06)', function () {
    $this->income->execute($this->user, [
        'to_account_id' => $this->bca->id,
        'category_id' => $this->salary->id,
        'amount' => 500_000,
    ]);

    expect($this->balance->forAccount($this->bca))->toBe(5_500_000);
});

it('records expense and tracks it on the category ledger (AC-07)', function () {
    $this->expense->execute($this->user, [
        'from_account_id' => $this->gopay->id,
        'category_id' => $this->fuel->id,
        'amount' => 25_000,
    ]);

    expect($this->balance->forAccount($this->gopay))->toBe(125_000)
        ->and($this->balance->forLedgerAccount($this->fuel->ledgerAccount))->toBe(25_000);
});

it('transfers money without changing the total (AC-08)', function () {
    $this->transfer->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'to_account_id' => $this->shopee->id,
        'amount' => 200_000,
    ]);

    expect($this->balance->forAccount($this->bca))->toBe(4_800_000)
        ->and($this->balance->forAccount($this->shopee))->toBe(700_000);

    $total = $this->balance->forAccount($this->bca)
        + $this->balance->forAccount($this->shopee)
        + $this->balance->forAccount($this->gopay);

    expect($total)->toBe(5_650_000);
});

it('rejects an expense that exceeds the balance and writes nothing (AC-22)', function () {
    $txBefore = Transaction::count();
    $entriesBefore = JournalEntry::count();

    expect(fn () => $this->expense->execute($this->user, [
        'from_account_id' => $this->gopay->id,
        'category_id' => $this->fuel->id,
        'amount' => 150_001,
    ]))->toThrow(InsufficientBalanceException::class);

    expect(Transaction::count())->toBe($txBefore)
        ->and(JournalEntry::count())->toBe($entriesBefore)
        ->and($this->balance->forAccount($this->gopay))->toBe(150_000);
});

it('rejects a transfer that exceeds the source balance', function () {
    expect(fn () => $this->transfer->execute($this->user, [
        'from_account_id' => $this->gopay->id,
        'to_account_id' => $this->bca->id,
        'amount' => 999_999,
    ]))->toThrow(InsufficientBalanceException::class);
});

it('rejects a transfer to the same account', function () {
    expect(fn () => $this->transfer->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'to_account_id' => $this->bca->id,
        'amount' => 1_000,
    ]))->toThrow(InvalidTransactionException::class);
});

it('does not allow using another user\'s account (AC-21)', function () {
    $other = User::factory()->create();
    $foreign = makeAccount($other, 'Foreign', AccountType::Bank, 1_000_000);

    expect(fn () => $this->expense->execute($this->user, [
        'from_account_id' => $foreign->id,
        'category_id' => $this->fuel->id,
        'amount' => 10_000,
    ]))->toThrow(ModelNotFoundException::class);
});

it('does not allow using another user\'s category', function () {
    $other = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($other);
    $foreignCategory = categoryNamed($other, 'Bensin', CategoryType::Expense);

    expect(fn () => $this->expense->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'category_id' => $foreignCategory->id,
        'amount' => 10_000,
    ]))->toThrow(ModelNotFoundException::class);
});

it('rejects an income category used for an expense', function () {
    expect(fn () => $this->expense->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'category_id' => $this->salary->id,
        'amount' => 10_000,
    ]))->toThrow(InvalidTransactionException::class);
});

it('rejects transactions on archived accounts', function () {
    $this->gopay->update(['status' => AccountStatus::Archived]);

    expect(fn () => $this->income->execute($this->user, [
        'to_account_id' => $this->gopay->id,
        'category_id' => $this->salary->id,
        'amount' => 10_000,
    ]))->toThrow(InvalidTransactionException::class);
});
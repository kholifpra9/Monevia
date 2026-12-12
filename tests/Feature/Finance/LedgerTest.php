<?php

use App\Domain\Finance\Ledger\Actions\PostTransactionAction;
use App\Domain\Finance\Ledger\Actions\ReverseTransactionAction;
use App\Domain\Finance\Ledger\Data\JournalLine;
use App\Domain\Finance\Ledger\Exceptions\InvalidJournalException;
use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Enums\LedgerAccountClass;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeLedger(User $user, string $name, LedgerAccountClass $class): LedgerAccount
{
    return LedgerAccount::create([
        'user_id' => $user->id,
        'name' => $name,
        'account_class' => $class,
        'normal_balance' => $class->normalBalance(),
    ]);
}

function post(User $user, TransactionType $type, int $amount, array $lines): Transaction
{
    return app(PostTransactionAction::class)->execute($user, [
        'transaction_type' => $type,
        'amount' => $amount,
        'transaction_date' => now()->toDateString(),
    ], $lines);
}

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->bca = makeLedger($this->user, 'BCA', LedgerAccountClass::Asset);
    $this->shopee = makeLedger($this->user, 'ShopeePay', LedgerAccountClass::Asset);
    $this->salary = makeLedger($this->user, 'Salary', LedgerAccountClass::Income);
    $this->food = makeLedger($this->user, 'Food', LedgerAccountClass::Expense);
    $this->balance = app(CalculateAccountBalanceService::class);
});

it('increases an asset balance on income', function () {
    post($this->user, TransactionType::Income, 500_000, [
        new JournalLine($this->bca->id, debit: 500_000),
        new JournalLine($this->salary->id, credit: 500_000),
    ]);

    expect($this->balance->forLedgerAccount($this->bca))->toBe(500_000);
});

it('decreases an asset balance on expense', function () {
    post($this->user, TransactionType::Income, 500_000, [
        new JournalLine($this->bca->id, debit: 500_000),
        new JournalLine($this->salary->id, credit: 500_000),
    ]);
    post($this->user, TransactionType::Expense, 30_000, [
        new JournalLine($this->food->id, debit: 30_000),
        new JournalLine($this->bca->id, credit: 30_000),
    ]);

    expect($this->balance->forLedgerAccount($this->bca))->toBe(470_000);
});

it('keeps total balance unchanged on transfer', function () {
    post($this->user, TransactionType::Income, 5_000_000, [
        new JournalLine($this->bca->id, debit: 5_000_000),
        new JournalLine($this->salary->id, credit: 5_000_000),
    ]);
    post($this->user, TransactionType::Transfer, 200_000, [
        new JournalLine($this->shopee->id, debit: 200_000),
        new JournalLine($this->bca->id, credit: 200_000),
    ]);

    expect($this->balance->forLedgerAccount($this->bca))->toBe(4_800_000)
        ->and($this->balance->forLedgerAccount($this->shopee))->toBe(200_000)
        ->and(
            $this->balance->forLedgerAccount($this->bca) + $this->balance->forLedgerAccount($this->shopee)
        )->toBe(5_000_000);
});

it('rejects an unbalanced journal and writes nothing', function () {
    expect(fn () => post($this->user, TransactionType::Income, 100_000, [
        new JournalLine($this->bca->id, debit: 100_000),
        new JournalLine($this->salary->id, credit: 90_000),
    ]))->toThrow(InvalidJournalException::class);

    expect(Transaction::count())->toBe(0)
        ->and(JournalEntry::count())->toBe(0);
});

it('rejects ledger accounts owned by another user', function () {
    $other = User::factory()->create();
    $foreign = makeLedger($other, 'Foreign Bank', LedgerAccountClass::Asset);

    expect(fn () => post($this->user, TransactionType::Income, 100_000, [
        new JournalLine($foreign->id, debit: 100_000),
        new JournalLine($this->salary->id, credit: 100_000),
    ]))->toThrow(InvalidJournalException::class);

    expect(Transaction::count())->toBe(0);
});

it('rejects a line that fills both sides', function () {
    expect(fn () => post($this->user, TransactionType::Income, 100_000, [
        new JournalLine($this->bca->id, debit: 100_000, credit: 100_000),
        new JournalLine($this->salary->id, credit: 100_000),
    ]))->toThrow(InvalidJournalException::class);
});

it('reverses a posted transaction and restores the balance', function () {
    $income = post($this->user, TransactionType::Income, 500_000, [
        new JournalLine($this->bca->id, debit: 500_000),
        new JournalLine($this->salary->id, credit: 500_000),
    ]);

    $reversal = app(ReverseTransactionAction::class)->execute($income, 'Salah input');

    expect($this->balance->forLedgerAccount($this->bca))->toBe(0)
        ->and($income->fresh()->status)->toBe(TransactionStatus::Reversed)
        ->and($reversal->reversal_of_id)->toBe($income->id);
});

it('cannot reverse the same transaction twice', function () {
    $income = post($this->user, TransactionType::Income, 500_000, [
        new JournalLine($this->bca->id, debit: 500_000),
        new JournalLine($this->salary->id, credit: 500_000),
    ]);

    app(ReverseTransactionAction::class)->execute($income);

    expect(fn () => app(ReverseTransactionAction::class)->execute($income))
        ->toThrow(InvalidJournalException::class);
});
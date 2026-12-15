<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Budgets\Actions\UpdateBudgetPlanAction;
use App\Domain\Finance\Budgets\Services\BudgetProgressService;
use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Domain\Finance\Ledger\Exceptions\ReversalWouldOverdrawException;
use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Domain\Finance\Savings\Actions\CreateSavingsFundAction;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Domain\Finance\Transactions\Actions\CancelTransactionAction;
use App\Domain\Finance\Transactions\Actions\EditTransactionAction;
use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
use App\Domain\Finance\Transactions\Actions\RecordIncomeAction;
use App\Domain\Finance\Transactions\Actions\TransferMoneyAction;
use App\Domain\Finance\Transactions\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00:00'));

    $this->user = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($this->user);

    $this->bca = makeAccount($this->user, 'BCA', AccountType::Bank, 5_000_000);
    $this->shopee = makeAccount($this->user, 'ShopeePay', AccountType::EWallet, 500_000);

    $this->fuel = categoryNamed($this->user, 'Bensin', CategoryType::Expense);
    $this->food = categoryNamed($this->user, 'Makan', CategoryType::Expense);
    $this->salary = categoryNamed($this->user, 'Gaji', CategoryType::Income);

    $this->balance = app(CalculateAccountBalanceService::class);

    $this->spend = fn (int $amount, array $extra = []) => app(RecordExpenseAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
        'amount' => $amount,
        ...$extra,
    ]);

    $this->earn = fn (int $amount, $account = null) => app(RecordIncomeAction::class)->execute($this->user, [
        'to_account_id' => ($account ?? $this->bca)->id,
        'category_id' => $this->salary->id,
        'amount' => $amount,
    ]);

    $this->cancel = fn (Transaction $t, ?string $reason = null) => app(CancelTransactionAction::class)
        ->execute($this->user, $t, $reason);

    $this->edit = fn (Transaction $t, array $data) => app(EditTransactionAction::class)
        ->execute($this->user, $t, $data);
});

// ---------- Batalkan ----------

it('cancels an expense and restores the balance', function () {
    $tx = ($this->spend)(100_000);

    $reversal = ($this->cancel)($tx, 'Salah catat');

    expect($this->balance->forAccount($this->bca))->toBe(5_000_000)
        ->and($tx->fresh()->status)->toBe(TransactionStatus::Reversed)
        ->and($reversal->reversal_of_id)->toBe($tx->id)
        ->and($this->balance->forLedgerAccount($this->fuel->ledgerAccount))->toBe(0);
});

it('cannot cancel an opening balance, a reversal, or the same transaction twice', function () {
    $opening = Transaction::where('to_account_id', $this->bca->id)->firstOrFail();
    $tx = ($this->spend)(10_000);
    $reversal = ($this->cancel)($tx);

    expect(fn () => ($this->cancel)($opening))->toThrow(InvalidTransactionException::class)
        ->and(fn () => ($this->cancel)($reversal))->toThrow(InvalidTransactionException::class)
        ->and(fn () => ($this->cancel)($tx->fresh()))->toThrow(InvalidTransactionException::class);
});

it('does not allow cancelling another user\'s transaction', function () {
    $tx = ($this->spend)(10_000);
    $other = User::factory()->create();

    expect(fn () => app(CancelTransactionAction::class)->execute($other, $tx))
        ->toThrow(ModelNotFoundException::class);
});

it('refuses to cancel an income whose money has already been spent', function () {
    $income = ($this->earn)(300_000, $this->shopee);                       // ShopeePay: 800.000
    ($this->spend)(700_000, ['from_account_id' => $this->shopee->id]);     // ShopeePay: 100.000
    $before = Transaction::count();

    expect(fn () => ($this->cancel)($income))->toThrow(ReversalWouldOverdrawException::class);

    expect(Transaction::count())->toBe($before)
        ->and($income->fresh()->status)->toBe(TransactionStatus::Posted)
        ->and($this->balance->forAccount($this->shopee))->toBe(100_000);
});

it('refuses to cancel when the balance would drop below protected funds', function () {
    $income = ($this->earn)(200_000);                                      // BCA: 5.200.000
    app(CreateSavingsFundAction::class)->execute($this->user, 'Dana Aman', 0, 0, null, $this->bca->id, 5_100_000);

    expect(fn () => ($this->cancel)($income))->toThrow(ReversalWouldOverdrawException::class);
});

it('allows cancelling an income while the balance stays covered', function () {
    $income = ($this->earn)(200_000);
    app(CreateSavingsFundAction::class)->execute($this->user, 'Dana Aman', 0, 0, null, $this->bca->id, 4_900_000);

    ($this->cancel)($income);

    expect($this->balance->forAccount($this->bca))->toBe(5_000_000)
        ->and(app(ProtectedFundService::class)->protectedOnAccount($this->bca))->toBe(4_900_000);
});

// ---------- Edit ----------

it('edits an expense as cancel plus replacement and keeps the audit trail (AC-23)', function () {
    $original = ($this->spend)(100_000);

    $replacement = ($this->edit)($original, [
        'from_account_id' => $this->bca->id,
        'category_id' => $this->food->id,
        'amount' => 150_000,
        'transaction_date' => '2026-12-11',
    ]);

    expect($original->fresh()->status)->toBe(TransactionStatus::Reversed)
        ->and($replacement->replaces_transaction_id)->toBe($original->id)
        ->and($replacement->amount)->toBe(150_000)
        ->and($this->balance->forAccount($this->bca))->toBe(4_850_000)
        ->and($this->balance->forLedgerAccount($this->fuel->ledgerAccount))->toBe(0)
        ->and($this->balance->forLedgerAccount($this->food->ledgerAccount))->toBe(150_000)
        // 1 transaksi asli + 1 pembatalan + 1 pengganti (+ saldo awal 2)
        ->and(Transaction::count())->toBe(5);
});

it('is atomic: a failing replacement leaves the original untouched', function () {
    $original = ($this->spend)(100_000);
    $before = Transaction::count();

    expect(fn () => ($this->edit)($original, [
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
        'amount' => 9_000_000,
        'transaction_date' => '2026-12-11',
    ]))->toThrow(InsufficientBalanceException::class);

    expect(Transaction::count())->toBe($before)
        ->and($original->fresh()->status)->toBe(TransactionStatus::Posted)
        ->and($this->balance->forAccount($this->bca))->toBe(4_900_000);
});

it('can change the account and the date', function () {
    $original = ($this->spend)(100_000);

    $replacement = ($this->edit)($original, [
        'from_account_id' => $this->shopee->id,
        'category_id' => $this->fuel->id,
        'amount' => 100_000,
        'transaction_date' => '2026-11-20',
    ]);

    expect($this->balance->forAccount($this->bca))->toBe(5_000_000)
        ->and($this->balance->forAccount($this->shopee))->toBe(400_000)
        ->and($replacement->transaction_date->toDateString())->toBe('2026-11-20')
        ->and($replacement->financialPeriod->start_date->toDateString())->toBe('2026-11-01');
});

it('edits a transfer', function () {
    $original = app(TransferMoneyAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'to_account_id' => $this->shopee->id,
        'amount' => 200_000,
    ]);

    ($this->edit)($original, [
        'from_account_id' => $this->bca->id,
        'to_account_id' => $this->shopee->id,
        'amount' => 300_000,
        'transaction_date' => '2026-12-11',
    ]);

    expect($this->balance->forAccount($this->bca))->toBe(4_700_000)
        ->and($this->balance->forAccount($this->shopee))->toBe(800_000);
});

it('refuses to edit an income down when its money is already spent', function () {
    $income = ($this->earn)(300_000, $this->shopee);
    ($this->spend)(700_000, ['from_account_id' => $this->shopee->id]);

    expect(fn () => ($this->edit)($income, [
        'to_account_id' => $this->shopee->id,
        'category_id' => $this->salary->id,
        'amount' => 100_000,
        'transaction_date' => '2026-12-11',
    ]))->toThrow(ReversalWouldOverdrawException::class);
});

it('cannot edit opening balances, adjustments or loan transactions', function () {
    $opening = Transaction::where('to_account_id', $this->bca->id)->firstOrFail();

    expect(fn () => ($this->edit)($opening, ['amount' => 1]))->toThrow(InvalidTransactionException::class);
});

it('keeps the budget consistent when an expense is edited', function () {
    app(UpdateBudgetPlanAction::class)->execute($this->user, [['category_id' => $this->fuel->id, 'amount' => 100_000]], 'current');
    $original = ($this->spend)(60_000);

    ($this->edit)($original, [
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
        'amount' => 80_000,
        'transaction_date' => '2026-12-11',
    ]);

    $period = app(FinancialPeriodService::class)->resolve($this->user, '2026-12-11');
    $item = collect(app(BudgetProgressService::class)->forPeriod($this->user, $period)['items'])
        ->firstWhere('category_id', $this->fuel->id);

    expect($item['used'])->toBe(80_000);   // bukan 140.000
});

it('re-draws the protected fund when an expense that used it is edited', function () {
    $fund = app(CreateSavingsFundAction::class)->execute($this->user, 'Dana Aman', 0, 0, null, $this->bca->id, 2_000_000);
    $original = ($this->spend)(150_000, ['protected_fund_id' => $fund->id]);

    ($this->edit)($original, [
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
        'amount' => 200_000,
        'transaction_date' => '2026-12-11',
        'protected_fund_id' => $fund->id,
        'protected_amount' => 200_000,
    ]);

    expect(app(ProtectedFundService::class)->fundBalanceOnAccount($fund, $this->bca->id))->toBe(1_800_000)
        ->and($this->balance->forAccount($this->bca))->toBe(4_800_000);
});
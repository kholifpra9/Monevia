<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Domain\Finance\Ledger\Actions\ReverseTransactionAction;
use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Domain\Finance\Savings\Actions\AllocateProtectedFundAction;
use App\Domain\Finance\Savings\Actions\CreateSavingsFundAction;
use App\Domain\Finance\Savings\Actions\ReleaseProtectedFundAction;
use App\Domain\Finance\Savings\Exceptions\InsufficientFundException;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Domain\Finance\Savings\Services\SavingsProgressService;
use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
use App\Domain\Finance\Transactions\Actions\TransferMoneyAction;
use App\Domain\Finance\Transactions\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Transactions\Exceptions\ProtectedFundsInUseException;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Models\SavingsFundEntry;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00:00'));

    $this->user = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($this->user);

    $this->bca = makeAccount($this->user, 'BCA', AccountType::Bank, 5_000_000);
    $this->shopee = makeAccount($this->user, 'ShopeePay', AccountType::EWallet, 500_000);
    $this->fuel = categoryNamed($this->user, 'Bensin', CategoryType::Expense);

    $this->balance = app(CalculateAccountBalanceService::class);
    $this->protectedFunds = app(ProtectedFundService::class);

    $this->createFund = fn (int $initial = 0, int $monthly = 500_000, string $name = 'Dana Aman') => app(CreateSavingsFundAction::class)
        ->execute($this->user, $name, 2_000_000, $monthly, null, $initial > 0 ? $this->bca->id : null, $initial);

    $this->allocate = fn ($fund, int $amount, $account = null) => app(AllocateProtectedFundAction::class)
        ->execute($this->user, $fund, ($account ?? $this->bca)->id, $amount);

    $this->release = fn ($fund, int $amount, $account = null) => app(ReleaseProtectedFundAction::class)
        ->execute($this->user, $fund, ($account ?? $this->bca)->id, $amount);

    $this->spend = fn (int $amount, array $extra = []) => app(RecordExpenseAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
        'amount' => $amount,
        ...$extra,
    ]);

    $this->transfer = fn (int $amount, array $extra = []) => app(TransferMoneyAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'to_account_id' => $this->shopee->id,
        'amount' => $amount,
        ...$extra,
    ]);

    $this->fundProgress = fn (string $date = '2026-12-11') => app(SavingsProgressService::class)->forFunds(
        $this->user,
        ...(function () use ($date) {
            $range = app(FinancialPeriodService::class)->rangeFor($this->user, $date);

            return [$range->start, $range->end];
        })(),
    )[0];
});

it('reserves money without changing the total (AC-12)', function () {
    $fund = ($this->createFund)(2_000_000);

    expect($this->protectedFunds->protectedOnAccount($this->bca))->toBe(2_000_000)
        ->and($this->balance->forAccount($this->bca))->toBe(5_000_000);

    ($this->allocate)($fund, 200_000);

    expect($this->protectedFunds->protectedOnAccount($this->bca))->toBe(2_200_000)
        ->and($this->balance->forAccount($this->bca))->toBe(5_000_000);
});

it('cannot protect more than the unprotected balance of the account', function () {
    $fund = ($this->createFund)(4_900_000);

    expect(fn () => ($this->allocate)($fund, 100_001))->toThrow(InsufficientFundException::class);
    expect(fn () => ($this->allocate)($fund, 100_000))->not->toThrow(Throwable::class);
});

it('releases protected money but never more than the fund holds on that account', function () {
    $fund = ($this->createFund)(500_000);

    ($this->release)($fund, 200_000);
    expect($this->protectedFunds->fundBalanceOnAccount($fund, $this->bca->id))->toBe(300_000);

    expect(fn () => ($this->release)($fund, 300_001))->toThrow(InsufficientFundException::class);
});

it('uses a protected fund for an expense without counting it twice (AC-13)', function () {
    $fund = ($this->createFund)(2_000_000);

    $expense = ($this->spend)(50_000, ['protected_fund_id' => $fund->id]);

    expect($this->protectedFunds->fundBalanceOnAccount($fund, $this->bca->id))->toBe(1_950_000)
        ->and($this->balance->forAccount($this->bca))->toBe(4_950_000)
        // pengeluaran tercatat sekali di ledger kategori
        ->and($this->balance->forLedgerAccount($this->fuel->ledgerAccount))->toBe(50_000)
        // aktivitas pemakaian tercatat dan tertaut ke transaksi
        ->and(SavingsFundEntry::where('linked_transaction_id', $expense->id)->count())->toBe(1);
});

it('blocks spending protected money unless a fund is chosen', function () {
    ($this->createFund)(4_900_000);   // bebas dipakai: Rp100.000

    expect(fn () => ($this->spend)(100_001))->toThrow(ProtectedFundsInUseException::class);
    expect(fn () => ($this->spend)(100_000))->not->toThrow(Throwable::class);
});

it('allows dipping into protected money only up to the amount drawn from the fund', function () {
    $fund = ($this->createFund)(4_900_000);

    expect(fn () => ($this->spend)(300_000, ['protected_fund_id' => $fund->id, 'protected_amount' => 100_000]))
        ->toThrow(ProtectedFundsInUseException::class);

    expect(fn () => ($this->spend)(300_000, ['protected_fund_id' => $fund->id, 'protected_amount' => 200_000]))
        ->not->toThrow(Throwable::class);
});

it('still reports a real shortfall as insufficient balance', function () {
    expect(fn () => ($this->spend)(5_000_001))
        ->toThrow(InsufficientBalanceException::class, 'tidak cukup');
});

it('rolls everything back when the fund cannot cover the draw', function () {
    $fund = ($this->createFund)(100_000);
    $before = Transaction::count();

    expect(fn () => ($this->spend)(200_000, ['protected_fund_id' => $fund->id, 'protected_amount' => 200_000]))
        ->toThrow(InsufficientFundException::class);

    expect(Transaction::count())->toBe($before)
        ->and($this->balance->forAccount($this->bca))->toBe(5_000_000)
        ->and($this->protectedFunds->fundBalanceOnAccount($fund, $this->bca->id))->toBe(100_000);
});

it('moves protected money along with a transfer', function () {
    $fund = ($this->createFund)(4_900_000);

    expect(fn () => ($this->transfer)(200_000))->toThrow(ProtectedFundsInUseException::class);

    ($this->transfer)(200_000, ['protected_fund_id' => $fund->id, 'protected_amount' => 200_000]);

    expect($this->protectedFunds->fundBalanceOnAccount($fund, $this->bca->id))->toBe(4_700_000)
        ->and($this->protectedFunds->fundBalanceOnAccount($fund, $this->shopee->id))->toBe(200_000)
        ->and($this->balance->forAccount($this->bca))->toBe(4_800_000)
        // total uang dan total dana terlindungi tidak berubah
        ->and(array_sum($this->protectedFunds->protectedByAccount($this->user)))->toBe(4_900_000)
        // pemindahan bukan tabungan baru
        ->and(($this->fundProgress)()['contributed'])->toBe(4_900_000);
});

it('restores the fund when an expense that used it is reversed', function () {
    $fund = ($this->createFund)(2_000_000);
    $expense = ($this->spend)(150_000, ['protected_fund_id' => $fund->id]);

    app(ReverseTransactionAction::class)->execute($expense);

    expect($this->protectedFunds->fundBalanceOnAccount($fund, $this->bca->id))->toBe(2_000_000)
        ->and($this->balance->forAccount($this->bca))->toBe(5_000_000);
});

it('restores both accounts when a transfer that moved protected money is reversed', function () {
    $fund = ($this->createFund)(4_900_000);
    $transfer = ($this->transfer)(200_000, ['protected_fund_id' => $fund->id, 'protected_amount' => 200_000]);

    app(ReverseTransactionAction::class)->execute($transfer);

    expect($this->protectedFunds->fundBalanceOnAccount($fund, $this->bca->id))->toBe(4_900_000)
        ->and($this->protectedFunds->fundBalanceOnAccount($fund, $this->shopee->id))->toBe(0);
});

it('tracks the monthly contribution and carries the balance over', function () {
    $fund = ($this->createFund)(0, 500_000);

    ($this->allocate)($fund, 200_000);

    expect(($this->fundProgress)())->toMatchArray([
        'balance' => 200_000,
        'monthly_target' => 500_000,
        'contributed' => 200_000,
        'contribution_remaining' => 300_000,
        'contribution_progress' => 40,
    ]);

    // Periode baru: target kontribusi dihitung ulang, saldo dana tetap terbawa
    $this->travelTo(CarbonImmutable::parse('2027-01-05 10:00:00'));

    expect(($this->fundProgress)('2027-01-05'))->toMatchArray([
        'balance' => 200_000,
        'contributed' => 0,
        'contribution_remaining' => 500_000,
    ]);
});

it('refuses a duplicate fund name', function () {
    ($this->createFund)(0, 0, 'Dana Aman');

    expect(fn () => ($this->createFund)(0, 0, 'dana aman'))
        ->toThrow(App\Domain\Finance\Savings\Exceptions\DuplicateSavingsFundException::class);
});
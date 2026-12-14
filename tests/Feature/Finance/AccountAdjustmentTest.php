<?php

use App\Domain\Finance\Accounts\Actions\AdjustAccountBalanceAction;
use App\Domain\Finance\Accounts\Exceptions\InvalidAdjustmentException;
use App\Domain\Finance\Accounts\Exceptions\StaleBalanceException;
use App\Domain\Finance\Dashboard\Services\DashboardOverviewService;
use App\Domain\Finance\Ledger\Actions\ReverseTransactionAction;
use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Domain\Finance\Savings\Actions\CreateSavingsFundAction;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\LedgerAccount;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00:00'));

    $this->user = User::factory()->create();
    $this->bca = makeAccount($this->user, 'BCA', AccountType::Bank, 5_000_000);
    $this->cash = makeAccount($this->user, 'Cash', AccountType::Cash, 350_000);

    $this->balance = app(CalculateAccountBalanceService::class);

    // $expected default: saldo aplikasi saat ini (seperti yang dilihat user di form)
    $this->adjust = fn (int $actual, ?int $expected = null, string $reason = 'Hitung ulang uang', $account = null, ?string $date = null) => app(AdjustAccountBalanceAction::class)->execute(
        $this->user,
        ($account ?? $this->bca)->id,
        $expected ?? $this->balance->forAccount($account ?? $this->bca),
        $actual,
        $reason,
        $date,
    );

    $this->overview = fn () => app(DashboardOverviewService::class)
        ->build($this->user, CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-31'));

    $this->ledger = fn (string $name) => LedgerAccount::where('user_id', $this->user->id)->where('name', $name)->firstOrFail();
});

it('books a surplus as an auditable adjustment with a balanced journal', function () {
    $tx = ($this->adjust)(5_100_000);

    expect($tx->transaction_type)->toBe(TransactionType::Adjustment)
        ->and($tx->amount)->toBe(100_000)
        ->and($tx->to_account_id)->toBe($this->bca->id)
        ->and($tx->from_account_id)->toBeNull()
        ->and($tx->description)->toBe('Hitung ulang uang')
        ->and($tx->journalEntries)->toHaveCount(2)
        ->and($this->balance->forAccount($this->bca))->toBe(5_100_000)
        ->and($this->balance->forLedgerAccount(($this->ledger)('Balance Adjustment Gain')))->toBe(100_000);
});

it('books a shortfall as an adjustment', function () {
    $tx = ($this->adjust)(4_950_000);

    expect($tx->amount)->toBe(50_000)
        ->and($tx->from_account_id)->toBe($this->bca->id)
        ->and($this->balance->forAccount($this->bca))->toBe(4_950_000)
        ->and($this->balance->forLedgerAccount(($this->ledger)('Balance Adjustment Loss')))->toBe(50_000);
});

it('reports adjustments separately from income and expense', function () {
    ($this->adjust)(5_100_000);                        // +100.000
    ($this->adjust)(4_970_000);                        // -130.000

    $period = ($this->overview)()['period'];

    expect($period['income'])->toBe(0)
        ->and($period['expense'])->toBe(0)
        ->and($period['adjustment'])->toBe(-30_000)
        ->and(($this->overview)()['liquid_balance'])->toBe(5_320_000);
});

it('requires a reason and writes nothing without one', function () {
    $before = Transaction::count();

    expect(fn () => ($this->adjust)(5_100_000, null, '   '))->toThrow(InvalidAdjustmentException::class);

    expect(Transaction::count())->toBe($before);
});

it('rejects an adjustment with no difference or a negative actual balance', function () {
    expect(fn () => ($this->adjust)(5_000_000))->toThrow(InvalidAdjustmentException::class)
        ->and(fn () => ($this->adjust)(-1))->toThrow(InvalidAdjustmentException::class);
});

it('rejects the adjustment when the balance changed after the user saw it', function () {
    $before = Transaction::count();

    expect(fn () => ($this->adjust)(5_100_000, 4_999_999))->toThrow(StaleBalanceException::class);

    expect(Transaction::count())->toBe($before)
        ->and($this->balance->forAccount($this->bca))->toBe(5_000_000);
});

it('cannot lower the balance below the protected funds', function () {
    app(CreateSavingsFundAction::class)->execute($this->user, 'Dana Aman', 0, 0, null, $this->bca->id, 2_000_000);

    expect(fn () => ($this->adjust)(1_999_999))->toThrow(InvalidAdjustmentException::class);
    expect(fn () => ($this->adjust)(2_000_000))->not->toThrow(Throwable::class);
});

it('rejects an archived account', function () {
    $this->cash->update(['status' => AccountStatus::Archived]);

    expect(fn () => ($this->adjust)(300_000, null, 'Koreksi', $this->cash))
        ->toThrow(InvalidTransactionException::class);
});

it('does not allow adjusting another user\'s account', function () {
    $other = User::factory()->create();
    $theirs = makeAccount($other, 'Theirs', AccountType::Bank, 1_000_000);

    expect(fn () => app(AdjustAccountBalanceAction::class)->execute($this->user, $theirs->id, 1_000_000, 900_000, 'Koreksi'))
        ->toThrow(ModelNotFoundException::class);
});

it('can be reversed like any other transaction', function () {
    $tx = ($this->adjust)(5_100_000);

    app(ReverseTransactionAction::class)->execute($tx);

    expect($this->balance->forAccount($this->bca))->toBe(5_000_000)
        ->and(($this->overview)()['period']['adjustment'])->toBe(0);
});

it('assigns the adjustment to the period of its date', function () {
    $tx = ($this->adjust)(5_100_000, null, 'Koreksi lama', null, '2026-11-20');

    expect($tx->financialPeriod->start_date->toDateString())->toBe('2026-11-01')
        // di luar periode dashboard Desember
        ->and(($this->overview)()['period']['adjustment'])->toBe(0);
});
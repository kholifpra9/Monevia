<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Dashboard\Services\DashboardOverviewService;
use App\Domain\Finance\Ledger\Actions\ReverseTransactionAction;
use App\Domain\Finance\Ledger\Exceptions\InvalidJournalException;
use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Domain\Finance\Loans\Actions\CreateLoanAction;
use App\Domain\Finance\Loans\Actions\ProcessLoanRepaymentAction;
use App\Domain\Finance\Loans\Exceptions\InvalidLoanOperationException;
use App\Domain\Finance\Loans\Exceptions\RepaymentExceedsOutstandingException;
use App\Domain\Finance\Loans\Services\LoanQueryService;
use App\Domain\Finance\Loans\Services\LoanStatusService;
use App\Domain\Finance\Savings\Actions\CreateSavingsFundAction;
use App\Domain\Finance\Transactions\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Transactions\Exceptions\ProtectedFundsInUseException;
use App\Enums\AccountType;
use App\Enums\LoanDirection;
use App\Enums\LoanStatus;
use App\Models\Loan;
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

    $this->balance = app(CalculateAccountBalanceService::class);

    $this->lend = fn (int $amount = 200_000, array $o = []) => app(CreateLoanAction::class)->execute(
        $this->user, LoanDirection::Lending, $o['contact'] ?? 'Budi', $amount,
        ($o['account'] ?? $this->bca)->id, $o['loan_date'] ?? '2026-12-11', $o['due_date'] ?? null,
    );

    $this->borrow = fn (int $amount = 500_000, array $o = []) => app(CreateLoanAction::class)->execute(
        $this->user, LoanDirection::Borrowing, $o['contact'] ?? 'Sari', $amount,
        ($o['account'] ?? $this->bca)->id, $o['loan_date'] ?? '2026-12-11', $o['due_date'] ?? null,
    );

    $this->repay = fn (Loan $loan, int $amount, $account = null, ?string $date = null) => app(ProcessLoanRepaymentAction::class)
        ->execute($this->user, $loan, ($account ?? $this->bca)->id, $amount, $date);

    $this->outstanding = fn (Loan $loan) => app(LoanStatusService::class)->outstanding($loan->fresh());

    $this->overview = fn () => app(DashboardOverviewService::class)
        ->build($this->user, CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-31'));
});

it('records lending as a receivable, not an expense (AC-14)', function () {
    $loan = ($this->lend)(200_000);
    $overview = ($this->overview)();

    expect($this->balance->forAccount($this->bca))->toBe(4_800_000)
        ->and(($this->outstanding)($loan))->toBe(200_000)
        ->and($loan->fresh()->status)->toBe(LoanStatus::Outstanding)
        ->and($overview['receivables'])->toBe(200_000)
        ->and($overview['period']['expense'])->toBe(0)
        // memberi pinjaman hanya memindahkan uang menjadi piutang
        ->and($overview['liquid_balance'])->toBe(5_300_000)
        ->and($overview['net_financial_position'])->toBe(5_500_000);
});

it('supports partial and full repayment of a loan given (AC-15)', function () {
    $loan = ($this->lend)(200_000);

    ($this->repay)($loan, 50_000);

    expect($this->balance->forAccount($this->bca))->toBe(4_850_000)
        ->and(($this->outstanding)($loan))->toBe(150_000)
        ->and($loan->fresh()->status)->toBe(LoanStatus::PartiallyPaid);

    ($this->repay)($loan, 150_000);

    expect(($this->outstanding)($loan))->toBe(0)
        ->and($loan->fresh()->status)->toBe(LoanStatus::FullyPaid)
        ->and(($this->overview)()['receivables'])->toBe(0)
        // pokok pinjaman bukan pemasukan
        ->and(($this->overview)()['period']['income'])->toBe(0);
});

it('records borrowing as a payable, not income (AC-16)', function () {
    $loan = ($this->borrow)(500_000);
    $overview = ($this->overview)();

    expect($this->balance->forAccount($this->bca))->toBe(5_500_000)
        ->and(($this->outstanding)($loan))->toBe(500_000)
        ->and($overview['payables'])->toBe(500_000)
        ->and($overview['period']['income'])->toBe(0)
        // meminjam tidak membuat kita lebih kaya
        ->and($overview['liquid_balance'])->toBe(6_000_000)
        ->and($overview['net_financial_position'])->toBe(5_500_000);
});

it('repays borrowed money without recording an expense (AC-17)', function () {
    $loan = ($this->borrow)(500_000);

    ($this->repay)($loan, 100_000);
    $overview = ($this->overview)();

    expect($this->balance->forAccount($this->bca))->toBe(5_400_000)
        ->and(($this->outstanding)($loan))->toBe(400_000)
        ->and($loan->fresh()->status)->toBe(LoanStatus::PartiallyPaid)
        ->and($overview['payables'])->toBe(400_000)
        ->and($overview['period']['expense'])->toBe(0);
});

it('rejects a repayment larger than the outstanding amount', function () {
    $loan = ($this->lend)(200_000);
    $before = Transaction::count();

    expect(fn () => ($this->repay)($loan, 200_001))->toThrow(RepaymentExceedsOutstandingException::class);

    expect(Transaction::count())->toBe($before);
});

it('rejects repaying a loan that is already settled', function () {
    $loan = ($this->lend)(200_000);
    ($this->repay)($loan, 200_000);

    expect(fn () => ($this->repay)($loan, 1))->toThrow(InvalidLoanOperationException::class);
});

it('checks the balance before lending or repaying a debt', function () {
    expect(fn () => ($this->lend)(5_000_001))->toThrow(InsufficientBalanceException::class);

    $debt = ($this->borrow)(500_000);

    // ShopeePay hanya punya Rp500.000
    expect(fn () => ($this->repay)($debt, 500_001, $this->shopee))
        ->toThrow(InsufficientBalanceException::class);
});

it('does not let a loan spend protected funds', function () {
    app(CreateSavingsFundAction::class)
        ->execute($this->user, 'Dana Aman', 0, 0, null, $this->bca->id, 4_900_000);

    expect(fn () => ($this->lend)(200_000))->toThrow(ProtectedFundsInUseException::class);
});

it('rejects a due date before the loan date', function () {
    expect(fn () => ($this->lend)(100_000, ['loan_date' => '2026-12-10', 'due_date' => '2026-12-01']))
        ->toThrow(InvalidLoanOperationException::class);
});

it('shows overdue only while something is still owed', function () {
    $loan = ($this->lend)(200_000, ['loan_date' => '2026-11-20', 'due_date' => '2026-12-05']);
    $queries = app(LoanQueryService::class);

    expect($queries->listFor($this->user)[0]['status'])->toBe('overdue');

    ($this->repay)($loan, 200_000);

    expect($queries->listFor($this->user)[0]['status'])->toBe('fully_paid');
});

it('restores the outstanding amount when a repayment is reversed', function () {
    $loan = ($this->lend)(200_000);
    $repayment = ($this->repay)($loan, 50_000);

    app(ReverseTransactionAction::class)->execute($repayment);

    expect(($this->outstanding)($loan))->toBe(200_000)
        ->and($loan->fresh()->status)->toBe(LoanStatus::Outstanding)
        ->and($this->balance->forAccount($this->bca))->toBe(4_800_000);
});

it('refuses to reverse the loan while repayments exist, but allows it afterwards', function () {
    $loan = ($this->lend)(200_000);
    $origin = Transaction::where('loan_id', $loan->id)->whereNull('reversal_of_id')->firstOrFail();
    $repayment = ($this->repay)($loan, 50_000);

    expect(fn () => app(ReverseTransactionAction::class)->execute($origin))
        ->toThrow(InvalidJournalException::class);

    app(ReverseTransactionAction::class)->execute($repayment);
    app(ReverseTransactionAction::class)->execute($origin->fresh());

    expect($loan->fresh()->status)->toBe(LoanStatus::Cancelled)
        ->and($this->balance->forAccount($this->bca))->toBe(5_000_000)
        ->and(($this->overview)()['receivables'])->toBe(0);
});

it('does not allow repaying another user\'s loan', function () {
    $loan = ($this->lend)(200_000);
    $other = User::factory()->create();
    $theirs = makeAccount($other, 'Theirs', AccountType::Bank, 1_000_000);

    expect(fn () => app(ProcessLoanRepaymentAction::class)->execute($other, $loan, $theirs->id, 10_000))
        ->toThrow(ModelNotFoundException::class);
});
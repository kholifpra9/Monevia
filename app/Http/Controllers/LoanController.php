<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Loans\Actions\CreateLoanAction;
use App\Domain\Finance\Loans\Actions\ProcessLoanRepaymentAction;
use App\Domain\Finance\Loans\Exceptions\InvalidLoanOperationException;
use App\Domain\Finance\Loans\Exceptions\RepaymentExceedsOutstandingException;
use App\Domain\Finance\Loans\Services\LoanQueryService;
use App\Domain\Finance\Loans\Services\LoanStatusService;
use App\Domain\Finance\Loans\Services\LoanSummaryService;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Domain\Finance\Transactions\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Enums\LoanDirection;
use App\Http\Requests\StoreLoanRepaymentRequest;
use App\Http\Requests\StoreLoanRequest;
use App\Support\TransactionPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    public function index(
        Request $request,
        LoanQueryService $loans,
        LoanSummaryService $summary,
        ProtectedFundService $protectedFunds,
    ): Response {
        $user = $request->user();

        return Inertia::render('loans/index', [
            'loans' => $loans->listFor($user),
            'totals' => $summary->totals($user),
            'accounts' => $protectedFunds->accountOverview($user),
        ]);
    }

    public function show(
        Request $request,
        string $loan,
        LoanQueryService $queries,
        LoanStatusService $status,
        ProtectedFundService $protectedFunds,
    ): Response {
        $user = $request->user();
        $loanModel = $user->loans()->findOrFail($loan);

        $item = $queries->present($loanModel, $status->outstanding($loanModel), CarbonImmutable::today());

        $history = $loanModel->transactions()
            ->with(['category:id,name', 'fromAccount:id,name', 'toAccount:id,name'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($t) => TransactionPresenter::toArray($t))
            ->values();

        $relatedAccounts = $history
            ->flatMap(fn ($t) => [$t['from_account'], $t['to_account']])
            ->filter()
            ->unique()
            ->values();

        return Inertia::render('loans/show', [
            'loan' => $item,
            'history' => $history,
            'related_accounts' => $relatedAccounts,
            'accounts' => $protectedFunds->accountOverview($user),
        ]);
    }

    public function store(StoreLoanRequest $request, CreateLoanAction $create): RedirectResponse
    {
        $d = $request->validated();

        try {
            $loan = $create->execute(
                $request->user(),
                LoanDirection::from($d['direction']),
                $d['contact_name'],
                (int) $d['amount'],
                $d['account_id'],
                $d['loan_date'],
                $d['due_date'] ?? null,
                $d['notes'] ?? null,
            );
        } catch (InsufficientBalanceException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        } catch (InvalidTransactionException $e) {
            throw ValidationException::withMessages(['account_id' => $e->getMessage()]);
        } catch (InvalidLoanOperationException $e) {
            throw ValidationException::withMessages(['form' => $e->getMessage()]);
        }

        return to_route('loans.show', $loan->id);
    }

    public function repay(StoreLoanRepaymentRequest $request, string $loan, ProcessLoanRepaymentAction $repay): RedirectResponse
    {
        $loanModel = $request->user()->loans()->findOrFail($loan);
        $d = $request->validated();

        try {
            $repay->execute(
                $request->user(), $loanModel, $d['account_id'], (int) $d['amount'],
                $d['transaction_date'] ?? null, $d['notes'] ?? null,
            );
        } catch (RepaymentExceedsOutstandingException|InsufficientBalanceException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        } catch (InvalidTransactionException $e) {
            throw ValidationException::withMessages(['account_id' => $e->getMessage()]);
        } catch (InvalidLoanOperationException $e) {
            throw ValidationException::withMessages(['form' => $e->getMessage()]);
        }

        return to_route('loans.show', $loanModel->id);
    }
}
<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Accounts\Actions\CreateAccountAction;
use App\Domain\Finance\Accounts\Actions\AdjustAccountBalanceAction;
use App\Domain\Finance\Accounts\Exceptions\InvalidAdjustmentException;
use App\Domain\Finance\Accounts\Exceptions\StaleBalanceException;
use App\Domain\Finance\Accounts\Services\AccountActivityService;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Http\Requests\StoreAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use App\Http\Requests\StoreAccountAdjustmentRequest;
use App\Support\TransactionPresenter;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function index(Request $request, CalculateAccountBalanceService $balances): Response
    {
        $accounts = $request->user()
            ->accounts()
            ->active()
            ->orderBy('display_order')
            ->get();

        $balanceMap = $balances->forAccounts($accounts);

        return Inertia::render('accounts/index', [
            'accounts' => $accounts->map(fn ($account) => [
                'id' => $account->id,
                'name' => $account->name,
                'account_type' => $account->account_type->value,
                'provider_name' => $account->provider_name,
                'is_primary' => $account->is_primary,
                'balance' => $balanceMap[$account->id],
            ])->values(),
            'total_balance' => array_sum($balanceMap),
        ]);
    }

    public function show(
        Request $request,
        string $account,
        CalculateAccountBalanceService $balances,
        ProtectedFundService $protectedFunds,
        AccountActivityService $activity,
    ): Response {
        $user = $request->user();
        $accountModel = $user->accounts()->findOrFail($account);

        $balance = $balances->forAccount($accountModel);
        $protected = $protectedFunds->protectedOnAccount($accountModel);
        $totals = $activity->totals($accountModel);

        $transactions = $user->transactions()
            ->where(fn ($q) => $q->where('from_account_id', $accountModel->id)->orWhere('to_account_id', $accountModel->id))
            ->with(['category:id,name', 'fromAccount:id,name', 'toAccount:id,name'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->through(fn ($t) => TransactionPresenter::toArray($t));

        return Inertia::render('accounts/show', [
            'account' => [
                'id' => $accountModel->id,
                'name' => $accountModel->name,
                'account_type' => $accountModel->account_type->value,
                'provider_name' => $accountModel->provider_name,
                'is_primary' => $accountModel->is_primary,
                'status' => $accountModel->status->value,
                'balance' => $balance,
                'protected' => $protected,
                'available' => $balance - $protected,
                'total_income' => $totals['income'],
                'total_expense' => $totals['expense'],
            ],
            'transactions' => $transactions,
        ]);
    }

    public function store(StoreAccountRequest $request, CreateAccountAction $createAccount): RedirectResponse
    {
        $createAccount->execute($request->user(), $request->validated());

        return to_route('accounts.index');
    }

    public function adjust(
        StoreAccountAdjustmentRequest $request,
        string $account,
        AdjustAccountBalanceAction $adjust,
    ): RedirectResponse {
        $accountModel = $request->user()->accounts()->findOrFail($account);
        $d = $request->validated();

        try {
            $adjust->execute(
                $request->user(),
                $accountModel->id,
                (int) $d['current_balance'],
                (int) $d['actual_balance'],
                $d['reason'],
                $d['transaction_date'] ?? null,
            );
        } catch (StaleBalanceException $e) {
            throw ValidationException::withMessages(['form' => $e->getMessage()]);
        } catch (InvalidAdjustmentException $e) {
            throw ValidationException::withMessages(['actual_balance' => $e->getMessage()]);
        } catch (InvalidTransactionException $e) {
            throw ValidationException::withMessages(['form' => $e->getMessage()]);
        }

        return to_route('accounts.show', $accountModel->id);
    }
}
<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Accounts\Actions\CreateAccountAction;
use App\Domain\Finance\Accounts\Actions\AdjustAccountBalanceAction;
use App\Domain\Finance\Accounts\Actions\ArchiveAccountAction;
use App\Domain\Finance\Accounts\Actions\DeleteAccountAction;
use App\Domain\Finance\Accounts\Actions\ReorderAccountsAction;
use App\Domain\Finance\Accounts\Actions\RestoreAccountAction;
use App\Domain\Finance\Accounts\Actions\SetPrimaryAccountAction;
use App\Domain\Finance\Accounts\Actions\UpdateAccountAction;
use App\Domain\Finance\Accounts\Exceptions\InvalidAccountOperationException;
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
use App\Http\Requests\UpdateAccountRequest;
use App\Models\Account;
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
            'archived' => $request->user()->accounts()->where('status', 'archived')->orderBy('name')->get(['id', 'name'])->values(),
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
                'notes' => $accountModel->notes,
                'has_transactions' => $user->transactions()->where(fn ($q) => $q->where('from_account_id', $accountModel->id)->orWhere('to_account_id', $accountModel->id))->exists(),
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

    private function mine(Request $request, string $account): Account
    {
        return $request->user()->accounts()->findOrFail($account);
    }

    /** Menjalankan aksi, mengubah kegagalan aturan menjadi pesan di form. */
    private function run(Request $request, string $account, \Closure $callback): RedirectResponse
    {
        $model = $this->mine($request, $account);

        try {
            $callback($model);
        } catch (InvalidAccountOperationException|InvalidTransactionException $e) {
            throw ValidationException::withMessages(['form' => $e->getMessage()]);
        }

        return to_route('accounts.show', $account);
    }

    public function update(UpdateAccountRequest $request, string $account, UpdateAccountAction $update): RedirectResponse
    {
        return $this->run($request, $account, fn ($a) => $update->execute($request->user(), $a, $request->validated()));
    }

    public function setPrimary(Request $request, string $account, SetPrimaryAccountAction $action): RedirectResponse
    {
        return $this->run($request, $account, fn ($a) => $action->execute($request->user(), $a));
    }

    public function archive(Request $request, string $account, ArchiveAccountAction $action): RedirectResponse
    {
        return $this->run($request, $account, fn ($a) => $action->execute($request->user(), $a));
    }

    public function restore(Request $request, string $account, RestoreAccountAction $action): RedirectResponse
    {
        return $this->run($request, $account, fn ($a) => $action->execute($request->user(), $a));
    }

    public function destroy(Request $request, string $account, DeleteAccountAction $action): RedirectResponse
    {
        $model = $this->mine($request, $account);

        try {
            $action->execute($request->user(), $model);
        } catch (InvalidAccountOperationException $e) {
            throw ValidationException::withMessages(['form' => $e->getMessage()]);
        }

        return to_route('accounts.index');
    }

    public function reorder(Request $request, ReorderAccountsAction $action): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['uuid', 'distinct']]);

        try {
            $action->execute($request->user(), $data['ids']);
        } catch (InvalidAccountOperationException $e) {
            throw ValidationException::withMessages(['form' => $e->getMessage()]);
        }

        return back();
    }
}
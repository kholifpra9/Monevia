<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Accounts\Actions\CreateAccountAction;
use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Http\Requests\StoreAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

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

    public function store(StoreAccountRequest $request, CreateAccountAction $createAccount): RedirectResponse
    {
        $createAccount->execute($request->user(), $request->validated());

        return to_route('accounts.index');
    }
}
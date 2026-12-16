<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FinancialCycleController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavingsController;
use App\Http\Controllers\TransactionController;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('accounts', AccountController::class)->only(['index', 'store']);
    Route::get('accounts/{account}', [AccountController::class, 'show'])->whereUuid('account')->name('accounts.show');
    Route::post('accounts/{account}/adjustments', [AccountController::class, 'adjust'])->whereUuid('account')->name('accounts.adjustments.store');

    Route::resource('transactions', TransactionController::class)->only(['index', 'create', 'store']);
    Route::get('transactions/{transaction}', [TransactionController::class, 'show'])->whereUuid('transaction')->name('transactions.show');
    Route::get('transactions/{transaction}/edit', [TransactionController::class, 'edit'])->whereUuid('transaction')->name('transactions.edit');
    Route::put('transactions/{transaction}', [TransactionController::class, 'update'])->whereUuid('transaction')->name('transactions.update');
    Route::post('transactions/{transaction}/cancel', [TransactionController::class, 'cancel'])->whereUuid('transaction')->name('transactions.cancel');

    Route::post('budgets/categories', [BudgetController::class, 'storeCategory'])->name('budgets.categories.store');
    Route::get('budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::put('budgets', [BudgetController::class, 'update'])->name('budgets.update');
    
    Route::get('savings', [SavingsController::class, 'index'])->name('savings.index');
    Route::post('savings', [SavingsController::class, 'store'])->name('savings.store');
    Route::get('savings/{fund}', [SavingsController::class, 'show'])->whereUuid('fund')->name('savings.show');
    Route::post('savings/{fund}/allocate', [SavingsController::class, 'allocate'])->whereUuid('fund')->name('savings.allocate');
    Route::post('savings/{fund}/release', [SavingsController::class, 'release'])->whereUuid('fund')->name('savings.release');

    Route::get('loans', [LoanController::class, 'index'])->name('loans.index');
    Route::post('loans', [LoanController::class, 'store'])->name('loans.store');
    Route::get('loans/{loan}', [LoanController::class, 'show'])->whereUuid('loan')->name('loans.show');
    Route::post('loans/{loan}/repayments', [LoanController::class, 'repay'])->whereUuid('loan')->name('loans.repayments.store');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('export/transactions', [ExportController::class, 'transactions'])->name('export.transactions');
    Route::get('export/reports/{section}', [ExportController::class, 'report'])->whereIn('section', ['categories', 'accounts'])->name('export.report');

    Route::get('settings/financial-cycle', [FinancialCycleController::class, 'edit'])->name('financial-cycle.edit');
    Route::put('settings/financial-cycle', [FinancialCycleController::class, 'update'])->name('financial-cycle.update');
    
});


if (app()->environment('e2e')) {
    Route::get('_e2e/login', function () {
        $user = User::factory()->create();
        event(new Registered($user)); 
        Auth::login($user);

        return redirect('/dashboard');
    });
}

require __DIR__.'/settings.php';

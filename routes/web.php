<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinancialCycleController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::resource('accounts', AccountController::class)->only(['index', 'store']);
    Route::resource('transactions', TransactionController::class)->only(['index', 'create', 'store']);
    Route::post('budgets/categories', [BudgetController::class, 'storeCategory'])->name('budgets.categories.store');
    Route::get('budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::put('budgets', [BudgetController::class, 'update'])->name('budgets.update');
    Route::get('settings/financial-cycle', [FinancialCycleController::class, 'edit'])->name('financial-cycle.edit');
    Route::put('settings/financial-cycle', [FinancialCycleController::class, 'update'])->name('financial-cycle.update');
    
});

require __DIR__.'/settings.php';

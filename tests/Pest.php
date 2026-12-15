<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Domain\Finance\Accounts\Actions\CreateAccountAction;
use App\Domain\Finance\Accounts\Actions\AdjustAccountBalanceAction;
use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Budgets\Actions\UpdateBudgetPlanAction;
use App\Domain\Finance\Loans\Actions\CreateLoanAction;
use App\Domain\Finance\Loans\Actions\ProcessLoanRepaymentAction;
use App\Domain\Finance\Savings\Actions\CreateSavingsFundAction;
use App\Domain\Finance\Transactions\Actions\CancelTransactionAction;
use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
use App\Domain\Finance\Transactions\Actions\RecordIncomeAction;
use App\Domain\Finance\Transactions\Actions\TransferMoneyAction;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Enums\LoanDirection;
use App\Models\Account;
use App\Models\Category;
use App\Models\User;


use Carbon\CarbonImmutable;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

function makeAccount(User $user, string $name, AccountType $type, int $initial): Account
{
    return app(CreateAccountAction::class)->execute($user, [
        'name' => $name,
        'account_type' => $type,
        'initial_balance' => $initial,
    ]);
}

function categoryNamed(User $user, string $name, CategoryType $type): Category
{
    return Category::where('user_id', $user->id)
        ->where('name', $name)
        ->where('category_type', $type)
        ->firstOrFail();
}

/**
 * Skenario tetap untuk tes laporan dan integritas. Waktu berakhir pada 11 Des 2026.
 *
 *   1 Nov  rekening: BCA 5.000.000, ShopeePay 500.000, Cash 350.000 (saldo awal)
 *  20 Nov  pengeluaran Bensin 70.000 (BCA)                       -> periode lalu
 *   1 Des  pemasukan Gaji 500.000 (BCA)
 *   3 Des  pengeluaran Makan 50.000 (Cash)
 *   5 Des  transfer BCA -> ShopeePay 200.000
 *   6 Des  pinjaman diberikan ke Budi 100.000 (BCA); 8 Des Budi bayar 40.000
 *   7 Des  pinjaman diterima dari Sari 300.000 (ShopeePay); 9 Des bayar 100.000
 *  10 Des  penyesuaian Cash 300.000 -> 290.000 (selisih kurang 10.000)
 *  11 Des  pengeluaran Bensin 25.000 lalu dibatalkan
 *  11 Des  Dana Aman 200.000 di BCA; anggaran Bensin 100.000 dan Makan 200.000
 */
function seedReportScenario(User $user): array
{
    test()->travelTo(CarbonImmutable::parse('2026-11-01 09:00:00'));
    app(SeedDefaultCategoriesAction::class)->execute($user);

    $bca = makeAccount($user, 'BCA', AccountType::Bank, 5_000_000);
    $shopee = makeAccount($user, 'ShopeePay', AccountType::EWallet, 500_000);
    $cash = makeAccount($user, 'Cash', AccountType::Cash, 350_000);

    test()->travelTo(CarbonImmutable::parse('2026-12-11 10:00:00'));

    $fuel = categoryNamed($user, 'Bensin', CategoryType::Expense);
    $food = categoryNamed($user, 'Makan', CategoryType::Expense);
    $salary = categoryNamed($user, 'Gaji', CategoryType::Income);

    $expense = fn ($account, $category, int $amount, string $date) => app(RecordExpenseAction::class)->execute($user, [
        'from_account_id' => $account->id,
        'category_id' => $category->id,
        'amount' => $amount,
        'transaction_date' => $date,
    ]);

    $expense($bca, $fuel, 70_000, '2026-11-20');

    app(RecordIncomeAction::class)->execute($user, [
        'to_account_id' => $bca->id,
        'category_id' => $salary->id,
        'amount' => 500_000,
        'transaction_date' => '2026-12-01',
    ]);

    $expense($cash, $food, 50_000, '2026-12-03');

    app(TransferMoneyAction::class)->execute($user, [
        'from_account_id' => $bca->id,
        'to_account_id' => $shopee->id,
        'amount' => 200_000,
        'transaction_date' => '2026-12-05',
    ]);

    $createLoan = app(CreateLoanAction::class);
    $lent = $createLoan->execute($user, LoanDirection::Lending, 'Budi', 100_000, $bca->id, '2026-12-06');
    $borrowed = $createLoan->execute($user, LoanDirection::Borrowing, 'Sari', 300_000, $shopee->id, '2026-12-07');

    $repay = app(ProcessLoanRepaymentAction::class);
    $repay->execute($user, $lent, $bca->id, 40_000, '2026-12-08');
    $repay->execute($user, $borrowed, $shopee->id, 100_000, '2026-12-09');

    app(AdjustAccountBalanceAction::class)->execute($user, $cash->id, 300_000, 290_000, 'Hitung ulang uang tunai', '2026-12-10');

    $cancelled = $expense($bca, $fuel, 25_000, '2026-12-11');
    app(CancelTransactionAction::class)->execute($user, $cancelled, 'Salah catat');

    $fund = app(CreateSavingsFundAction::class)->execute($user, 'Dana Aman', 2_000_000, 500_000, null, $bca->id, 200_000);

    app(UpdateBudgetPlanAction::class)->execute($user, [
        ['category_id' => $fuel->id, 'amount' => 100_000],
        ['category_id' => $food->id, 'amount' => 200_000],
    ], 'current');

    return compact('bca', 'shopee', 'cash', 'fuel', 'food', 'salary', 'lent', 'borrowed', 'fund', 'cancelled');
}

<?php

use App\Domain\Finance\Accounts\Actions\ArchiveAccountAction;
use App\Domain\Finance\Accounts\Actions\DeleteAccountAction;
use App\Domain\Finance\Accounts\Actions\ReorderAccountsAction;
use App\Domain\Finance\Accounts\Actions\RestoreAccountAction;
use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Accounts\Actions\SetPrimaryAccountAction;
use App\Domain\Finance\Accounts\Actions\UpdateAccountAction;
use App\Domain\Finance\Accounts\Exceptions\InvalidAccountOperationException;
use App\Domain\Finance\Budgets\Actions\UpdateBudgetPlanAction;
use App\Domain\Finance\Categories\Actions\ReorderCategoriesAction;
use App\Domain\Finance\Categories\Actions\SetCategoryActiveAction;
use App\Domain\Finance\Categories\Actions\UpdateCategoryAction;
use App\Domain\Finance\Categories\Exceptions\DuplicateCategoryException;
use App\Domain\Finance\Savings\Actions\AllocateProtectedFundAction;
use App\Domain\Finance\Savings\Actions\ArchiveSavingsFundAction;
use App\Domain\Finance\Savings\Actions\CreateSavingsFundAction;
use App\Domain\Finance\Savings\Actions\ReleaseProtectedFundAction;
use App\Domain\Finance\Savings\Actions\UpdateSavingsFundAction;
use App\Domain\Finance\Savings\Exceptions\DuplicateSavingsFundException;
use App\Domain\Finance\Savings\Exceptions\InvalidSavingsOperationException;
use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
use App\Domain\Finance\Transactions\Actions\TransferMoneyAction;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Models\Account;
use App\Models\BudgetPeriodItem;
use App\Models\BudgetPlanItem;
use App\Models\Category;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($this->user);

    $this->bca = makeAccount($this->user, 'BCA', AccountType::Bank, 5_000_000);   // utama (pertama)
    $this->cash = makeAccount($this->user, 'Cash', AccountType::Cash, 0);         // tanpa transaksi
    $this->shopee = makeAccount($this->user, 'ShopeePay', AccountType::EWallet, 500_000);
});

// ---------- Rekening ----------

it('renames an account and its ledger account', function () {
    app(UpdateAccountAction::class)->execute($this->user, $this->bca, [
        'name' => 'BCA Utama', 'account_type' => 'bank', 'provider_name' => 'BCA', 'notes' => 'gaji',
    ]);

    expect($this->bca->fresh()->name)->toBe('BCA Utama')
        ->and(LedgerAccount::find($this->bca->ledger_account_id)->name)->toBe('BCA Utama');
});

it('moves the primary flag and refuses archived accounts', function () {
    app(SetPrimaryAccountAction::class)->execute($this->user, $this->shopee);

    expect($this->bca->fresh()->is_primary)->toBeFalse()
        ->and($this->shopee->fresh()->is_primary)->toBeTrue();

    // Cash bersaldo nol dan bukan rekening utama, jadi boleh diarsipkan
    app(ArchiveAccountAction::class)->execute($this->user, $this->cash);

    expect(fn () => app(SetPrimaryAccountAction::class)->execute($this->user, $this->cash->fresh()))
        ->toThrow(InvalidTransactionException::class);
});

it('archives only a non-primary account with zero balance', function () {
    expect(fn () => app(ArchiveAccountAction::class)->execute($this->user, $this->bca))
        ->toThrow(InvalidAccountOperationException::class, 'utama');

    expect(fn () => app(ArchiveAccountAction::class)->execute($this->user, $this->shopee))
        ->toThrow(InvalidAccountOperationException::class, 'Saldo');

    app(ArchiveAccountAction::class)->execute($this->user, $this->cash);

    expect($this->cash->fresh()->status)->toBe(AccountStatus::Archived);
});

it('blocks new transactions on an archived account until it is restored', function () {
    app(ArchiveAccountAction::class)->execute($this->user, $this->cash);

    $transfer = fn () => app(TransferMoneyAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id, 'to_account_id' => $this->cash->id, 'amount' => 1_000,
    ]);

    expect($transfer)->toThrow(InvalidTransactionException::class);

    app(RestoreAccountAction::class)->execute($this->user, $this->cash);

    expect($transfer)->not->toThrow(Throwable::class);
});

it('deletes only accounts without transactions', function () {
    expect(fn () => app(DeleteAccountAction::class)->execute($this->user, $this->bca))
        ->toThrow(InvalidAccountOperationException::class, 'transaksi');

    app(SetPrimaryAccountAction::class)->execute($this->user, $this->cash);

    expect(fn () => app(DeleteAccountAction::class)->execute($this->user, $this->cash->fresh()))
        ->toThrow(InvalidAccountOperationException::class, 'utama');

    app(SetPrimaryAccountAction::class)->execute($this->user, $this->shopee);
    $ledgerId = $this->cash->ledger_account_id;
    app(DeleteAccountAction::class)->execute($this->user, $this->cash->fresh());

    expect(Account::find($this->cash->id))->toBeNull()
        ->and(LedgerAccount::find($ledgerId))->toBeNull();
});

it('reorders active accounts and rejects an incomplete list', function () {
    app(ReorderAccountsAction::class)->execute($this->user, [$this->shopee->id, $this->bca->id, $this->cash->id]);

    expect($this->shopee->fresh()->display_order)->toBe(0)
        ->and($this->bca->fresh()->display_order)->toBe(1)
        ->and($this->cash->fresh()->display_order)->toBe(2);

    expect(fn () => app(ReorderAccountsAction::class)->execute($this->user, [$this->bca->id]))
        ->toThrow(InvalidAccountOperationException::class);
});

// ---------- Kategori ----------

it('renames a category together with its ledger account and rejects duplicates', function () {
    $fuel = categoryNamed($this->user, 'Bensin', CategoryType::Expense);

    app(UpdateCategoryAction::class)->execute($this->user, $fuel, 'BBM', '⛽');

    expect($fuel->fresh()->name)->toBe('BBM')
        ->and($fuel->fresh()->icon)->toBe('⛽')
        ->and(LedgerAccount::find($fuel->ledger_account_id)->name)->toBe('BBM');

    expect(fn () => app(UpdateCategoryAction::class)->execute($this->user, $fuel, 'makan'))
        ->toThrow(DuplicateCategoryException::class);
});

it('releases the budget item on deactivation but keeps past snapshots', function () {
    $fuel = categoryNamed($this->user, 'Bensin', CategoryType::Expense);
    app(UpdateBudgetPlanAction::class)->execute($this->user, [['category_id' => $fuel->id, 'amount' => 100_000]], 'current');

    app(SetCategoryActiveAction::class)->execute($this->user, $fuel, false);

    expect(BudgetPlanItem::count())->toBe(0)
        ->and(BudgetPeriodItem::count())->toBe(1);
});

it('does not allow transactions on a deactivated category, and allows them again after reactivation', function () {
    $fuel = categoryNamed($this->user, 'Bensin', CategoryType::Expense);
    $spend = fn () => app(RecordExpenseAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id, 'category_id' => $fuel->id, 'amount' => 1_000,
    ]);

    app(SetCategoryActiveAction::class)->execute($this->user, $fuel, false);
    expect($spend)->toThrow(InvalidTransactionException::class);

    app(SetCategoryActiveAction::class)->execute($this->user, $fuel, true);
    expect($spend)->not->toThrow(Throwable::class);
});

it('reorders categories of one type', function () {
    $ids = Category::where('user_id', $this->user->id)->where('category_type', 'expense')
        ->orderBy('display_order')->pluck('id')->reverse()->values()->all();

    app(ReorderCategoriesAction::class)->execute($this->user, CategoryType::Expense, $ids);

    expect(Category::find($ids[0])->display_order)->toBe(0);
});

// ---------- Dana ----------

it('edits a fund and rejects a duplicate name', function () {
    $fund = app(CreateSavingsFundAction::class)->execute($this->user, 'Dana Aman', 1_000_000, 100_000);
    app(CreateSavingsFundAction::class)->execute($this->user, 'Liburan');

    app(UpdateSavingsFundAction::class)->execute($this->user, $fund, 'Dana Darurat', 2_000_000, 200_000, 'catatan');

    expect($fund->fresh())->name->toBe('Dana Darurat')->target_amount->toBe(2_000_000);

    expect(fn () => app(UpdateSavingsFundAction::class)->execute($this->user, $fund, 'liburan', 0, 0, null))
        ->toThrow(DuplicateSavingsFundException::class);
});

it('archives a fund only when its balance is zero', function () {
    $fund = app(CreateSavingsFundAction::class)->execute($this->user, 'Dana Aman', 0, 0, null, $this->bca->id, 200_000);
    $archive = app(ArchiveSavingsFundAction::class);

    expect(fn () => $archive->archive($this->user, $fund))->toThrow(InvalidSavingsOperationException::class);

    app(ReleaseProtectedFundAction::class)->execute($this->user, $fund, $this->bca->id, 200_000);
    $archive->archive($this->user, $fund);

    expect(fn () => app(AllocateProtectedFundAction::class)->execute($this->user, $fund->fresh(), $this->bca->id, 1_000))
        ->toThrow(InvalidSavingsOperationException::class);

    $archive->restore($this->user, $fund);

    expect(fn () => app(AllocateProtectedFundAction::class)->execute($this->user, $fund->fresh(), $this->bca->id, 1_000))
        ->not->toThrow(Throwable::class);
});

// ---------- HTTP ----------

it('exposes the management endpoints with validation and isolation', function () {
    $this->actingAs($this->user)->put("/accounts/{$this->cash->id}", [
        'name' => 'BCA', 'account_type' => 'cash',
    ])->assertSessionHasErrors('name');

    $this->actingAs($this->user)->post("/accounts/{$this->shopee->id}/archive")->assertSessionHasErrors('form');

    $this->actingAs($this->user)->get('/categories')
        ->assertInertia(fn ($page) => $page->component('categories/index')->has('categories.expense', 9));

    $other = User::factory()->create();

    $this->actingAs($other)->post("/accounts/{$this->cash->id}/archive")->assertNotFound();
    $this->actingAs($other)->delete("/accounts/{$this->cash->id}")->assertNotFound();
    $this->actingAs($other)->put('/categories/'.categoryNamed($this->user, 'Bensin', CategoryType::Expense)->id, ['name' => 'X'])->assertNotFound();
});
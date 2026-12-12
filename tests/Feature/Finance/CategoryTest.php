<?php

use App\Domain\Finance\Categories\Actions\CreateCategoryAction;
use App\Domain\Finance\Categories\Exceptions\DuplicateCategoryException;
use App\Enums\CategoryType;
use App\Enums\LedgerAccountClass;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->create = fn (string $name, CategoryType $type = CategoryType::Expense) => app(CreateCategoryAction::class)
        ->execute($this->user, $type, $name);
});

it('creates a category with its own expense ledger account', function () {
    $category = ($this->create)('Jajan Anak');
    $ledger = LedgerAccount::find($category->ledger_account_id);

    expect($category->is_active)->toBeTrue()
        ->and($ledger->account_class)->toBe(LedgerAccountClass::Expense)
        ->and($ledger->related_entity_id)->toBe($category->id);
});

it('normalizes the name', function () {
    expect(($this->create)('  Jajan    Anak  ')->name)->toBe('Jajan Anak');
});

it('rejects an active duplicate regardless of case', function () {
    ($this->create)('Jajan Anak');

    expect(fn () => ($this->create)('jajan anak'))->toThrow(DuplicateCategoryException::class);
});

it('reactivates an inactive category with the same name', function () {
    $original = ($this->create)('Jajan Anak');
    $original->update(['is_active' => false]);

    $again = ($this->create)('Jajan Anak');

    expect($again->id)->toBe($original->id)
        ->and($again->fresh()->is_active)->toBeTrue();
});

it('allows the same name for income and for other users', function () {
    ($this->create)('Hadiah', CategoryType::Income);
    $expense = ($this->create)('Hadiah', CategoryType::Expense);

    $other = User::factory()->create();
    $theirs = app(CreateCategoryAction::class)->execute($other, CategoryType::Expense, 'Hadiah');

    expect($expense->id)->not->toBe($theirs->id);
});

it('appends display order', function () {
    $a = ($this->create)('A');
    $b = ($this->create)('B');

    expect($b->display_order)->toBe($a->display_order + 1);
});
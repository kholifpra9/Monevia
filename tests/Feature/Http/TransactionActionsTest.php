<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00:00'));

    $this->user = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($this->user);
    $this->bca = makeAccount($this->user, 'BCA', AccountType::Bank, 5_000_000);
    $this->fuel = categoryNamed($this->user, 'Bensin', CategoryType::Expense);

    $this->expense = app(RecordExpenseAction::class)->execute($this->user, [
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
        'amount' => 100_000,
        'description' => 'Isi bensin',
    ]);

    $this->opening = Transaction::where('to_account_id', $this->bca->id)->whereNull('category_id')->firstOrFail();
});

it('shows the detail with the journal and permitted actions', function () {
    $this->actingAs($this->user)->get("/transactions/{$this->expense->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('transactions/show')
            ->where('transaction.can_edit', true)
            ->where('transaction.can_cancel', true)
            ->where('transaction.description', 'Isi bensin')
            ->has('journal', 2)
        );

    $this->actingAs($this->user)->get("/transactions/{$this->opening->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('transaction.can_edit', false)
            ->where('transaction.can_cancel', false)
        );
});

it('returns 404 for another user\'s transaction (AC-21)', function () {
    $other = User::factory()->create();

    $this->actingAs($other)->get("/transactions/{$this->expense->id}")->assertNotFound();
    $this->actingAs($other)->get("/transactions/{$this->expense->id}/edit")->assertNotFound();
    $this->actingAs($other)->put("/transactions/{$this->expense->id}", [])->assertNotFound();
    $this->actingAs($other)->post("/transactions/{$this->expense->id}/cancel")->assertNotFound();
});

it('cancels a transaction and links the reversal', function () {
    $this->actingAs($this->user)->post("/transactions/{$this->expense->id}/cancel", ['reason' => 'Salah catat'])
        ->assertRedirect("/transactions/{$this->expense->id}");

    $this->actingAs($this->user)->get("/transactions/{$this->expense->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('transaction.status', 'reversed')
            ->where('transaction.can_cancel', false)
            ->whereNot('transaction.reversed_by_id', null)
        );
});

it('does not allow cancelling an opening balance', function () {
    $this->actingAs($this->user)->post("/transactions/{$this->opening->id}/cancel")
        ->assertSessionHasErrors('form');
});

it('loads the edit form prefilled', function () {
    $this->actingAs($this->user)->get("/transactions/{$this->expense->id}/edit")
        ->assertInertia(fn (Assert $page) => $page
            ->component('transactions/edit')
            ->where('transaction.type', 'expense')
            ->where('transaction.amount', '100000')
            ->where('transaction.from_account_id', $this->bca->id)
            ->has('accounts')
            ->has('funds')
        );

    $this->actingAs($this->user)->get("/transactions/{$this->opening->id}/edit")->assertNotFound();
});

it('replaces the transaction on update and redirects to the new one', function () {
    $response = $this->actingAs($this->user)->put("/transactions/{$this->expense->id}", [
        'amount' => 150_000,
        'transaction_date' => '2026-12-11',
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
        'description' => 'Isi bensin (koreksi)',
    ]);

    $replacement = Transaction::where('replaces_transaction_id', $this->expense->id)->firstOrFail();

    $response->assertRedirect("/transactions/{$replacement->id}");

    expect($replacement->amount)->toBe(150_000)
        ->and($this->expense->fresh()->status->value)->toBe('reversed');
});

it('ignores a type sent on update (the type cannot change)', function () {
    $this->actingAs($this->user)->put("/transactions/{$this->expense->id}", [
        'type' => 'income',
        'amount' => 120_000,
        'transaction_date' => '2026-12-11',
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
    ])->assertSessionHasNoErrors();

    $replacement = Transaction::where('replaces_transaction_id', $this->expense->id)->firstOrFail();

    expect($replacement->transaction_type->value)->toBe('expense');
});

it('shows validation and domain errors on update', function () {
    $this->actingAs($this->user)->put("/transactions/{$this->expense->id}", [
        'amount' => 9_000_000,
        'transaction_date' => '2026-12-11',
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
    ])->assertSessionHasErrors('amount');

    $this->actingAs($this->user)->put("/transactions/{$this->expense->id}", [
        'amount' => -5,
        'transaction_date' => '2026-12-11',
        'from_account_id' => $this->bca->id,
        'category_id' => $this->fuel->id,
    ])->assertSessionHasErrors('amount');

    // gagal berarti transaksi asli tetap aktif
    expect($this->expense->fresh()->status->value)->toBe('posted');
});
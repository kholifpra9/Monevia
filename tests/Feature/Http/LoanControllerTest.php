<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Loans\Actions\CreateLoanAction;
use App\Enums\AccountType;
use App\Enums\LoanDirection;
use App\Models\Loan;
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

    $this->loan = app(CreateLoanAction::class)->execute(
        $this->user, LoanDirection::Lending, 'Budi', 200_000, $this->bca->id, '2026-12-11',
    );
});

it('redirects guests to login', function () {
    $this->get('/loans')->assertRedirect('/login');
});

it('lists loans with totals', function () {
    $this->actingAs($this->user)->get('/loans')
        ->assertInertia(fn (Assert $page) => $page
            ->component('loans/index')
            ->has('loans', 1)
            ->where('loans.0.outstanding', 200_000)
            ->where('totals.receivables', 200_000)
            ->where('totals.payables', 0)
        );
});

it('creates a borrowing and redirects to its detail', function () {
    $this->actingAs($this->user)->post('/loans', [
        'direction' => 'borrowing',
        'contact_name' => 'Sari',
        'amount' => 500_000,
        'account_id' => $this->bca->id,
        'loan_date' => '2026-12-11',
        'due_date' => '2027-01-11',
    ])->assertRedirect();

    expect(Loan::where('contact_name', 'Sari')->firstOrFail()->direction)->toBe(LoanDirection::Borrowing);
});

it('validates the loan form', function () {
    $this->actingAs($this->user)->post('/loans', [
        'direction' => 'lending',
        'contact_name' => '',
        'amount' => 100_000,
        'account_id' => $this->bca->id,
        'loan_date' => '2026-12-11',
        'due_date' => '2026-12-01',
    ])->assertSessionHasErrors(['contact_name', 'due_date']);
});

it('shows an insufficient balance error on the amount field', function () {
    $this->actingAs($this->user)->post('/loans', [
        'direction' => 'lending',
        'contact_name' => 'Rudi',
        'amount' => 9_000_000,
        'account_id' => $this->bca->id,
        'loan_date' => '2026-12-11',
    ])->assertSessionHasErrors('amount');
});

it('records a repayment and rejects an overpayment', function () {
    $this->actingAs($this->user)->post("/loans/{$this->loan->id}/repayments", [
        'account_id' => $this->bca->id,
        'amount' => 50_000,
    ])->assertRedirect("/loans/{$this->loan->id}");

    $this->actingAs($this->user)->post("/loans/{$this->loan->id}/repayments", [
        'account_id' => $this->bca->id,
        'amount' => 999_999,
    ])->assertSessionHasErrors('amount');

    $this->actingAs($this->user)->get("/loans/{$this->loan->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('loans/show')
            ->where('loan.outstanding', 150_000)
            ->where('loan.status', 'partially_paid')
            ->has('history', 2)
        );
});

it('returns 404 for another user\'s loan (AC-21)', function () {
    $other = User::factory()->create();

    $this->actingAs($other)->get("/loans/{$this->loan->id}")->assertNotFound();
    $this->actingAs($other)->post("/loans/{$this->loan->id}/repayments", [
        'account_id' => $this->bca->id,
        'amount' => 1,
    ])->assertNotFound();
});

it('shows receivables, payables and net position on the dashboard', function () {
    $this->actingAs($this->user)->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('overview.receivables', 200_000)
            ->where('overview.payables', 0)
            ->where('overview.net_financial_position', 5_000_000)
        );
});
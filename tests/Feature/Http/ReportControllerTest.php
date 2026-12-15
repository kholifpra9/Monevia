<?php

use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->s = seedReportScenario($this->user);
});

it('redirects guests to login', function () {
    $this->get('/reports')->assertRedirect('/login');
    $this->get('/export/transactions')->assertRedirect('/login');
});

it('renders the report page', function () {
    $this->actingAs($this->user)->get('/reports')
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/index')
            ->where('range.key', 'period')
            ->where('range.aligned', true)
            ->where('overview.income', 500_000)
            ->where('overview.position.net_position', 6_220_000)
            ->where('reconciliation.reconciled', true)
            ->where('categories.expense.items.0.name', 'Makan')
            ->where('budget.has_budget', true)
            ->has('trend', 6)
        );
});

it('supports the other ranges', function () {
    $this->actingAs($this->user)->get('/reports?range=previous_period')
        ->assertInertia(fn (Assert $page) => $page->where('overview.expense', 70_000)->where('range.key', 'previous_period'));

    $this->actingAs($this->user)->get('/reports?range=last_month')
        ->assertInertia(fn (Assert $page) => $page->where('overview.expense', 70_000)->where('range.aligned', false)->where('budget', null));

    $this->actingAs($this->user)->get('/reports?range=custom&from=2026-12-01&to=2026-12-10')
        ->assertInertia(fn (Assert $page) => $page->where('overview.expense', 50_000));
});

it('validates the range', function () {
    $this->actingAs($this->user)->get('/reports?range=custom&from=2026-12-01')->assertSessionHasErrors('to');
    $this->actingAs($this->user)->get('/reports?range=custom&from=2026-12-10&to=2026-12-01')->assertSessionHasErrors('to');
    $this->actingAs($this->user)->get('/reports?range=forever')->assertSessionHasErrors('range');
});

it('exports the transactions as CSV with the same filters as the history', function () {
    $response = $this->actingAs($this->user)->get('/export/transactions?type=expense');
    $content = $response->streamedContent();

    $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');

    expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue()
        ->and($content)->toContain('tanggal,jenis,status')
        ->and($content)->toContain('Bensin')
        ->and($content)->toContain('Makan')
        ->and($content)->not->toContain('Gaji');   // pemasukan tidak ikut karena filter jenis
});

it('neutralizes spreadsheet formulas in exported text', function () {
    app(RecordExpenseAction::class)->execute($this->user, [
        'from_account_id' => $this->s['bca']->id,
        'category_id' => $this->s['food']->id,
        'amount' => 1_000,
        'description' => '=HYPERLINK("http://x")',
    ]);

    $content = $this->actingAs($this->user)->get('/export/transactions')->streamedContent();

    expect($content)->toContain("'=HYPERLINK")
        ->and($content)->not->toContain(',=HYPERLINK');
});

it('never exports another user\'s data', function () {
    $other = User::factory()->create();
    $account = makeAccount($other, 'Theirs', App\Enums\AccountType::Bank, 1_000_000);
    app(App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction::class)->execute($other);

    app(RecordExpenseAction::class)->execute($other, [
        'from_account_id' => $account->id,
        'category_id' => categoryNamed($other, 'Makan', App\Enums\CategoryType::Expense)->id,
        'amount' => 5_000,
        'description' => 'RAHASIA',
    ]);

    expect($this->actingAs($this->user)->get('/export/transactions')->streamedContent())->not->toContain('RAHASIA');
});

it('exports the category and account reports', function () {
    $categories = $this->actingAs($this->user)->get('/export/reports/categories')->streamedContent();
    $accounts = $this->actingAs($this->user)->get('/export/reports/accounts')->streamedContent();

    expect($categories)->toContain('jenis,kategori,nominal,persen')->toContain('Makan')->toContain('Gaji')
        ->and($accounts)->toContain('rekening,jenis,saldo_awal,masuk,keluar,saldo_akhir')->toContain('BCA')->toContain('5170000');

    $this->actingAs($this->user)->get('/export/reports/unknown')->assertNotFound();
});
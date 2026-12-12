<?php

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Transactions\Actions\RecordIncomeAction;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Models\FinancialCycleSetting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00:00'));

    $this->user = User::factory()->create();
    app(SeedDefaultCategoriesAction::class)->execute($this->user);
    $this->bca = makeAccount($this->user, 'BCA', AccountType::Bank, 1_000_000);
    $this->salary = categoryNamed($this->user, 'Gaji', CategoryType::Income);
});

it('shows the previous and a custom period on the dashboard (AC-24)', function () {
    app(RecordIncomeAction::class)->execute($this->user, [
        'to_account_id' => $this->bca->id,
        'category_id' => $this->salary->id,
        'amount' => 500_000,
        'transaction_date' => '2026-11-20',
    ]);

    $this->actingAs($this->user)->get('/dashboard?period=previous')
        ->assertInertia(fn (Assert $page) => $page
            ->where('selected_period.key', 'previous')
            ->where('selected_period.start', '2026-11-01')
            ->where('overview.period.income', 500_000)
        );

    $this->actingAs($this->user)->get('/dashboard?period=custom&from=2026-11-15&to=2026-11-30')
        ->assertInertia(fn (Assert $page) => $page
            ->where('overview.period.income', 500_000)
        );

    $this->actingAs($this->user)->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('selected_period.start', '2026-12-01')
            ->where('overview.period.income', 0)
        );
});

it('validates a custom range', function () {
    $this->actingAs($this->user)->get('/dashboard?period=custom&from=2026-11-15')
        ->assertSessionHasErrors('to');
});

it('renders the cycle settings page', function () {
    $this->actingAs($this->user)->get('/settings/financial-cycle')
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/financial-cycle')
            ->where('current_period.start', '2026-12-01')
            ->where('active_rule.cycle_type', 'calendar_monthly')
            ->has('history', 1)
            ->where('history.0.is_initial', true)
        );
});

it('changes the cycle only after confirmation', function () {
    $payload = [
        'cycle_type' => 'payday',
        'anchor_day' => 26,
        'effective_from' => '2026-12-26',
    ];

    $this->actingAs($this->user)->put('/settings/financial-cycle', $payload)
        ->assertSessionHasErrors('confirm');

    $this->actingAs($this->user)->put('/settings/financial-cycle', $payload + ['confirm' => true])
        ->assertRedirect('/settings/financial-cycle');

    expect(FinancialCycleSetting::where('user_id', $this->user->id)->count())->toBe(2);
});

it('requires an anchor day for payday and custom cycles', function () {
    $this->actingAs($this->user)->put('/settings/financial-cycle', [
        'cycle_type' => 'payday',
        'effective_from' => '2027-01-01',
    ])->assertSessionHasErrors('anchor_day');
});
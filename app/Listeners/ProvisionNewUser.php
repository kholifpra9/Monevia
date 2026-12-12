<?php

namespace App\Listeners;

use App\Domain\Finance\Accounts\Actions\SeedDefaultCategoriesAction;
use App\Domain\Finance\Ledger\Services\SystemLedgerAccountService;
use App\Models\Profile;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;

class ProvisionNewUser
{
    public function __construct(
        private readonly SystemLedgerAccountService $systemLedger,
        private readonly SeedDefaultCategoriesAction $seedCategories,
    ) {}

    public function handle(Registered $event): void
    {
        $user = $event->user;

        DB::transaction(function () use ($user) {
            Profile::firstOrCreate(
                ['user_id' => $user->id],
                ['display_name' => $user->name],
            );

            $this->systemLedger->openingBalanceEquity($user);
            $this->seedCategories->execute($user);
        });
    }
}
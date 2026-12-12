<?php

namespace App\Domain\Finance\Accounts\Actions;

use App\Enums\CategoryType;
use App\Enums\LedgerAccountClass;
use App\Models\Category;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SeedDefaultCategoriesAction
{
    private const INCOME = [
        'Gaji', 'Freelance', 'Bisnis', 'Hadiah', 'Uang Saku', 'Pemasukan Lain',
    ];

    private const EXPENSE = [
        'Makan', 'Transportasi', 'Bensin', 'Belanja', 'Hiburan',
        'Tagihan', 'Kesehatan', 'Pendidikan', 'Pengeluaran Lain',
    ];

    public function execute(User $user): void
    {
        DB::transaction(function () use ($user) {
            $this->seed($user, CategoryType::Income, LedgerAccountClass::Income, self::INCOME);
            $this->seed($user, CategoryType::Expense, LedgerAccountClass::Expense, self::EXPENSE);
        });
    }

    /** @param  list<string>  $names */
    private function seed(User $user, CategoryType $type, LedgerAccountClass $class, array $names): void
    {
        foreach ($names as $index => $name) {
            $exists = Category::where('user_id', $user->id)
                ->where('category_type', $type)
                ->where('name', $name)
                ->exists();

            if ($exists) {
                continue; // idempotent
            }

            $ledger = LedgerAccount::create([
                'user_id' => $user->id,
                'name' => $name,
                'account_class' => $class,
                'normal_balance' => $class->normalBalance(),
                'related_entity_type' => 'category',
            ]);

            $category = Category::create([
                'user_id' => $user->id,
                'ledger_account_id' => $ledger->id,
                'name' => $name,
                'category_type' => $type,
                'display_order' => $index,
                'is_active' => true,
            ]);

            $ledger->update(['related_entity_id' => $category->id]);
        }
    }
}
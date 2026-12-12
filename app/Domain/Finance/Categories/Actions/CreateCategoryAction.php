<?php

namespace App\Domain\Finance\Categories\Actions;

use App\Domain\Finance\Categories\Exceptions\DuplicateCategoryException;
use App\Enums\CategoryType;
use App\Enums\LedgerAccountClass;
use App\Models\Category;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreateCategoryAction
{
    public function execute(User $user, CategoryType $type, string $name, ?string $icon = null): Category
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));

        if ($name === '') {
            throw new InvalidArgumentException('Nama kategori tidak boleh kosong.');
        }

        return DB::transaction(function () use ($user, $type, $name, $icon) {
            $existing = Category::query()
                ->where('user_id', $user->id)
                ->where('category_type', $type)
                ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($existing->is_active) {
                    throw new DuplicateCategoryException("Kategori {$existing->name} sudah ada.");
                }

                // Nama yang pernah dinonaktifkan: aktifkan lagi, histori transaksinya tetap utuh
                $existing->update(['is_active' => true]);

                return $existing;
            }

            $class = $type === CategoryType::Income ? LedgerAccountClass::Income : LedgerAccountClass::Expense;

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
                'icon' => $icon,
                'display_order' => (Category::where('user_id', $user->id)->where('category_type', $type)->max('display_order') ?? -1) + 1,
                'is_active' => true,
            ]);

            $ledger->update(['related_entity_id' => $category->id]);

            return $category;
        });
    }
}
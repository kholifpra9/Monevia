<?php

namespace App\Domain\Finance\Categories\Actions;

use App\Domain\Finance\Categories\Exceptions\DuplicateCategoryException;
use App\Models\Category;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateCategoryAction
{
    public function execute(User $user, Category $category, string $name, ?string $icon = null): Category
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));

        return DB::transaction(function () use ($user, $category, $name, $icon) {
            $category = Category::query()->where('user_id', $user->id)->whereKey($category->id)->lockForUpdate()->firstOrFail();

            $duplicate = Category::query()
                ->where('user_id', $user->id)
                ->where('category_type', $category->category_type)
                ->whereKeyNot($category->id)
                ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
                ->exists();

            if ($duplicate) {
                throw new DuplicateCategoryException("Kategori {$name} sudah ada.");
            }

            $category->update(['name' => $name, 'icon' => $icon]);
            LedgerAccount::whereKey($category->ledger_account_id)->update(['name' => $name]);

            return $category;
        });
    }
}
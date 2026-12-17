<?php

namespace App\Domain\Finance\Categories\Actions;

use App\Domain\Finance\Categories\Exceptions\InvalidCategoryOperationException;
use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReorderCategoriesAction
{
    /** @param  list<string>  $ids  seluruh kategori jenis tersebut (aktif dan nonaktif) sesuai urutan baru */
    public function execute(User $user, CategoryType $type, array $ids): void
    {
        DB::transaction(function () use ($user, $type, $ids) {
            $all = Category::where('user_id', $user->id)->where('category_type', $type)->lockForUpdate()->pluck('id')->all();

            if (count($ids) !== count($all) || array_diff($ids, $all) !== []) {
                throw new InvalidCategoryOperationException('Daftar urutan tidak sesuai dengan kategori yang ada.');
            }

            foreach (array_values($ids) as $index => $id) {
                Category::whereKey($id)->update(['display_order' => $index]);
            }
        });
    }
}
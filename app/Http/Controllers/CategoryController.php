<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Categories\Actions\CreateCategoryAction;
use App\Domain\Finance\Categories\Actions\ReorderCategoriesAction;
use App\Domain\Finance\Categories\Actions\SetCategoryActiveAction;
use App\Domain\Finance\Categories\Actions\UpdateCategoryAction;
use App\Domain\Finance\Categories\Exceptions\DuplicateCategoryException;
use App\Domain\Finance\Categories\Exceptions\InvalidCategoryOperationException;
use App\Enums\CategoryType;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $groups = $request->user()->categories()
            ->orderBy('display_order')
            ->get(['id', 'name', 'icon', 'is_active', 'category_type'])
            ->groupBy(fn (Category $c) => $c->category_type->value)
            ->map(fn ($group) => $group->map(fn (Category $c) => [
                'id' => $c->id, 'name' => $c->name, 'icon' => $c->icon, 'is_active' => $c->is_active,
            ])->values());

        return Inertia::render('categories/index', [
            'categories' => ['expense' => $groups->get('expense', []), 'income' => $groups->get('income', [])],
        ]);
    }

    public function store(Request $request, CreateCategoryAction $create): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['income', 'expense'])],
            'name' => ['required', 'string', 'max:50'],
        ]);

        try {
            $create->execute($request->user(), CategoryType::from($data['type']), $data['name']);
        } catch (DuplicateCategoryException $e) {
            throw ValidationException::withMessages(['name' => $e->getMessage()]);
        }

        return to_route('categories.index');
    }

    public function update(UpdateCategoryRequest $request, string $category, UpdateCategoryAction $update): RedirectResponse
    {
        $model = $request->user()->categories()->findOrFail($category);

        try {
            $update->execute($request->user(), $model, $request->validated('name'), $request->validated('icon'));
        } catch (DuplicateCategoryException $e) {
            throw ValidationException::withMessages(['name' => $e->getMessage()]);
        }

        return to_route('categories.index');
    }

    public function deactivate(Request $request, string $category, SetCategoryActiveAction $action): RedirectResponse
    {
        $action->execute($request->user(), $request->user()->categories()->findOrFail($category), false);

        return to_route('categories.index');
    }

    public function activate(Request $request, string $category, SetCategoryActiveAction $action): RedirectResponse
    {
        $action->execute($request->user(), $request->user()->categories()->findOrFail($category), true);

        return to_route('categories.index');
    }

    public function reorder(Request $request, ReorderCategoriesAction $action): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['income', 'expense'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['uuid', 'distinct'],
        ]);

        try {
            $action->execute($request->user(), CategoryType::from($data['type']), $data['ids']);
        } catch (InvalidCategoryOperationException $e) {
            throw ValidationException::withMessages(['form' => $e->getMessage()]);
        }

        return back();
    }
}
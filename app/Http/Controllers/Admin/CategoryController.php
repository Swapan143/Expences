<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\ExpenseCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * List categories, with optional name and status filters.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ExpenseCategory::class);

        $search = trim(mb_substr($request->string('search')->toString(), 0, 100));
        $status = CategoryStatus::tryFrom($request->string('status')->toString());

        $categories = ExpenseCategory::query()
            ->withCount('expenses')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where('name', 'like', '%'.addcslashes($search, '%_\\').'%');
            })
            ->when($status instanceof CategoryStatus, function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.categories.index', [
            'categories' => $categories,
            'search' => $search,
            'status' => $status?->value ?? '',
            'statuses' => CategoryStatus::cases(),
        ]);
    }

    /**
     * Show the form for creating a category.
     */
    public function create(): View
    {
        Gate::authorize('create', ExpenseCategory::class);

        return view('admin.categories.create', [
            'category' => new ExpenseCategory,
        ]);
    }

    /**
     * Store a newly created category.
     */
    public function store(CategoryRequest $request): RedirectResponse
    {
        ExpenseCategory::query()->create($request->safe()->only(['name', 'description', 'status']));

        return redirect()
            ->route('admin.categories.index')
            ->with('status', 'Category created.');
    }

    /**
     * Show the form for editing a category.
     */
    public function edit(ExpenseCategory $category): View
    {
        Gate::authorize('update', $category);

        return view('admin.categories.edit', [
            'category' => $category,
        ]);
    }

    /**
     * Update the given category.
     */
    public function update(CategoryRequest $request, ExpenseCategory $category): RedirectResponse
    {
        $category->update($request->safe()->only(['name', 'description', 'status']));

        return redirect()
            ->route('admin.categories.index')
            ->with('status', 'Category updated.');
    }

    /**
     * Delete an unused category, or deactivate one that already has expenses.
     */
    public function destroy(ExpenseCategory $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        if ($category->expenses()->withTrashed()->exists()) {
            $category->update(['status' => CategoryStatus::Inactive]);

            return redirect()
                ->route('admin.categories.index')
                ->with('status', $category->name.' has expenses, so it was marked inactive instead of deleted.')
                ->with('status_level', 'warning');
        }

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('status', $name.' deleted.');
    }
}

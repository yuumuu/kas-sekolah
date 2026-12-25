<?php

namespace App\Http\Controllers\Settings;

use App\Enums\CategoryType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('create', Category::class);

        $categories = Category::query()
            ->withCount(['transactions', 'children'])
            ->orderByDesc('is_active')
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'type' => $c->type->value,
                'parent_id' => $c->parent_id,
                'keywords' => $c->keywords,
                'is_active' => $c->is_active,
                'is_used' => ($c->transactions_count + $c->children_count) > 0,
            ]);

        return Inertia::render('settings/Categories', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request, CategoryService $service): RedirectResponse
    {
        Gate::authorize('create', Category::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(CategoryType::class)],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $service->create($validated, $request->user(), $request->ip());

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category, CategoryService $service): RedirectResponse
    {
        Gate::authorize('update', $category);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(CategoryType::class)],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ]);

        $service->update($category, $validated, $request->user(), $request->ip());

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function toggleActive(Request $request, Category $category, CategoryService $service): RedirectResponse
    {
        Gate::authorize('update', $category);

        $updated = $service->toggleActive($category, $request->user(), $request->ip());
        $label = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Kategori berhasil {$label}.");
    }

    public function destroy(Request $request, Category $category, CategoryService $service): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $service->delete($category, $request->user(), $request->ip());

        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}

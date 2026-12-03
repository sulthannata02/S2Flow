<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function store(StoreCategoryRequest $request, Wallet $wallet): RedirectResponse
    {
        $validated = $request->validated();

        $category = Category::create([
            'wallet_id' => $wallet->id,
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'icon' => $validated['icon'] ?? 'tag',
        ]);

        ActivityLog::create([
            'wallet_id' => $wallet->id,
            'user_id' => $request->user()->id,
            'action' => 'category.created',
            'description' => "{$request->user()->name} menambahkan kategori \"{$category->name}\" ({$category->type}).",
        ]);

        return back()->with('status', "Kategori \"{$category->name}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Wallet $wallet, Category $category): RedirectResponse
    {
        Gate::authorize('manageCategories', $wallet);

        if ((int) $category->wallet_id !== (int) $wallet->id) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('categories', 'name')
                    ->where(fn ($q) => $q->where('wallet_id', $wallet->id)->where('type', $category->type))
                    ->ignore($category->id),
            ],
            'icon' => ['nullable', 'string', Rule::in(['salary', 'gift', 'food', 'transport', 'bills', 'shopping', 'health', 'entertainment', 'education', 'tag'])],
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'icon' => $validated['icon'] ?? $category->icon,
        ]);

        return back()->with('status', "Kategori \"{$category->name}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, Wallet $wallet, Category $category): RedirectResponse
    {
        Gate::authorize('manageCategories', $wallet);

        if ((int) $category->wallet_id !== (int) $wallet->id) {
            abort(404);
        }

        $name = $category->name;
        $category->delete();

        ActivityLog::create([
            'wallet_id' => $wallet->id,
            'user_id' => $request->user()->id,
            'action' => 'category.deleted',
            'description' => "{$request->user()->name} menghapus kategori \"{$name}\".",
        ]);

        return back()->with('status', "Kategori \"{$name}\" berhasil dihapus.");
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBudgetLimitRequest;
use App\Models\ActivityLog;
use App\Models\BudgetLimit;
use App\Models\Category;
use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BudgetLimitController extends Controller
{
    public function store(StoreBudgetLimitRequest $request, Wallet $wallet): RedirectResponse
    {
        $validated = $request->validated();
        $month = $validated['month'];
        $year = (int) substr($month, 0, 4);
        $mon = (int) substr($month, 5, 2);

        $category = Category::where('wallet_id', $wallet->id)
            ->findOrFail($validated['category_id']);

        $currentSpent = round((float) $wallet->transactions()
            ->where('type', 'expense')
            ->where('category_id', $category->id)
            ->whereYear('transaction_date', $year)
            ->whereMonth('transaction_date', $mon)
            ->sum('amount'), 2);

        $limitAmount = round((float) $validated['limit_amount'], 2);

        BudgetLimit::updateOrCreate(
            [
                'wallet_id' => $wallet->id,
                'category_id' => $category->id,
                'month' => $month,
            ],
            [
                'limit_amount' => $limitAmount,
                'spent_amount' => $currentSpent,
            ]
        );

        ActivityLog::create([
            'wallet_id' => $wallet->id,
            'user_id' => $request->user()->id,
            'action' => 'budget.updated',
            'description' => "{$request->user()->name} mengatur batas anggaran \"{$category->name}\" ({$month}) sebesar ".$wallet->formatAmount($limitAmount).'.',
        ]);

        return redirect()
            ->route('wallets.show', ['wallet' => $wallet, 'month' => $month])
            ->with('status', "Batas anggaran \"{$category->name}\" bulan {$month} berhasil disimpan.");
    }

    public function destroy(Request $request, Wallet $wallet, BudgetLimit $budgetLimit): RedirectResponse
    {
        Gate::authorize('manageBudget', $wallet);

        if ((int) $budgetLimit->wallet_id !== (int) $wallet->id) {
            abort(404);
        }

        $categoryName = $budgetLimit->category?->name ?? 'Kategori';
        $month = $budgetLimit->month;
        $budgetLimit->delete();

        ActivityLog::create([
            'wallet_id' => $wallet->id,
            'user_id' => $request->user()->id,
            'action' => 'budget.deleted',
            'description' => "{$request->user()->name} menghapus batas anggaran \"{$categoryName}\" ({$month}).",
        ]);

        return redirect()
            ->route('wallets.show', ['wallet' => $wallet, 'month' => $month])
            ->with('status', "Batas anggaran \"{$categoryName}\" berhasil dihapus.");
    }
}

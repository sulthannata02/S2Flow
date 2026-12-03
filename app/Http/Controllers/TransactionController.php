<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\TransactionService;
use App\Services\WalletPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TransactionController extends Controller
{
    public function store(
        StoreTransactionRequest $request,
        Wallet $wallet,
        TransactionService $transactionService,
        WalletPresenter $presenter
    ): JsonResponse {
        $result = $transactionService->record($wallet, $request->user(), $request->validated());
        $freshWallet = $result['wallet'];

        return response()->json([
            'message' => 'Transaksi berhasil dicatat.',
            'transaction' => $presenter->transaction($result['transaction'], $freshWallet, $request->user()),
            'wallet' => [
                'id' => $freshWallet->id,
                'balance' => (float) $freshWallet->balance,
                'balance_formatted' => $freshWallet->formatAmount($freshWallet->balance),
            ],
            'budget_limit' => $result['budget_limit']
                ? $presenter->budgetLimit($result['budget_limit'], $freshWallet)
                : null,
            'budget_warning' => $result['budget_warning'],
            'summary' => $presenter->summary($freshWallet),
            'activity_log' => $presenter->activityLog($result['activity_log']),
        ], 201);
    }

    public function filter(Request $request, Wallet $wallet, WalletPresenter $presenter): JsonResponse
    {
        Gate::authorize('view', $wallet);

        $query = $wallet->transactions()
            ->with(['category', 'user', 'relatedWallet']);

        if ($request->filled('type') && in_array($request->input('type'), ['income', 'expense', 'transfer'], true)) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }

        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->input('end_date'));
        }

        if ($request->filled('q')) {
            $term = '%'.mb_strtolower(trim((string) $request->input('q'))).'%';
            $query->where(function ($sub) use ($term) {
                $sub->whereRaw('LOWER(title) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(notes, \'\')) LIKE ?', [$term]);
            });
        }

        $transactions = $query
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(150)
            ->get();

        $viewer = $request->user();
        $serialized = $transactions->map(
            fn (Transaction $tx) => $presenter->transaction($tx, $wallet, $viewer)
        )->values();

        return response()->json([
            'transactions' => $serialized,
            'count' => $serialized->count(),
            'wallet' => [
                'id' => $wallet->id,
                'balance' => (float) $wallet->balance,
                'balance_formatted' => $wallet->formatAmount($wallet->balance),
            ],
            'summary' => $presenter->summary($wallet),
        ]);
    }

    public function destroy(
        Request $request,
        Transaction $transaction,
        TransactionService $transactionService,
        WalletPresenter $presenter
    ): JsonResponse {
        $wallet = $transaction->wallet;
        Gate::authorize('deleteTransaction', [$wallet, $transaction]);

        $result = $transactionService->delete($transaction, $request->user());
        $freshWallet = $result['wallet'];

        return response()->json([
            'message' => 'Transaksi berhasil dihapus dan saldo diperbarui.',
            'deleted_id' => $result['deleted_id'],
            'wallet' => [
                'id' => $freshWallet->id,
                'balance' => (float) $freshWallet->balance,
                'balance_formatted' => $freshWallet->formatAmount($freshWallet->balance),
            ],
            'budget_limit' => $result['budget_limit']
                ? $presenter->budgetLimit($result['budget_limit'], $freshWallet)
                : null,
            'summary' => $presenter->summary($freshWallet),
            'activity_log' => $presenter->activityLog($result['activity_log']),
        ]);
    }
}

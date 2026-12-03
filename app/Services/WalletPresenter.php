<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BudgetLimit;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;

class WalletPresenter
{
    /**
     * Compute aggregate inflow, outflow, and net cashflow for a wallet.
     *
     * @return array<string, mixed>
     */
    public function summary(Wallet $wallet, ?string $month = null): array
    {
        $query = $wallet->transactions();

        if ($month !== null && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $year = (int) substr($month, 0, 4);
            $mon = (int) substr($month, 5, 2);
            $query->whereYear('transaction_date', $year)
                ->whereMonth('transaction_date', $mon);
        }

        $transactions = $query->get(['type', 'transfer_direction', 'amount']);

        $totalIncome = 0.0;
        $totalExpense = 0.0;

        foreach ($transactions as $tx) {
            $amount = (float) $tx->amount;
            if ($tx->type === 'income' || ($tx->type === 'transfer' && $tx->transfer_direction === 'in')) {
                $totalIncome += $amount;
            } else {
                $totalExpense += $amount;
            }
        }

        $totalIncome = round($totalIncome, 2);
        $totalExpense = round($totalExpense, 2);
        $netFlow = round($totalIncome - $totalExpense, 2);

        return [
            'balance' => (float) $wallet->balance,
            'balance_formatted' => $wallet->formatAmount($wallet->balance),
            'total_income' => $totalIncome,
            'total_income_formatted' => $wallet->formatAmount($totalIncome),
            'total_expense' => $totalExpense,
            'total_expense_formatted' => $wallet->formatAmount($totalExpense),
            'net_flow' => $netFlow,
            'net_flow_formatted' => ($netFlow >= 0 ? '+' : '-').$wallet->formatAmount(abs($netFlow)),
            'transaction_count' => $transactions->count(),
        ];
    }

    /**
     * Format a transaction model into a consistent JSON representation.
     *
     * @return array<string, mixed>
     */
    public function transaction(Transaction $tx, Wallet $wallet, User $viewer): array
    {
        $isInflow = $tx->isInflow();
        $canDelete = $tx->type !== 'transfer'
            && $viewer->can('deleteTransaction', [$wallet, $tx]);

        $categoryName = $tx->category?->name;
        if ($tx->type === 'transfer') {
            $peerName = $tx->relatedWallet?->name ?? 'Dompet Lain';
            $categoryName = $tx->transfer_direction === 'in'
                ? 'Transfer dari '.$peerName
                : 'Transfer ke '.$peerName;
        }

        return [
            'id' => $tx->id,
            'wallet_id' => $tx->wallet_id,
            'user_id' => $tx->user_id,
            'user_name' => $tx->user?->name ?? 'Pengguna',
            'category_id' => $tx->category_id,
            'category_name' => $categoryName ?? 'Tanpa Kategori',
            'category_icon' => $tx->type === 'transfer' ? 'transfer' : ($tx->category?->icon ?? 'tag'),
            'type' => $tx->type,
            'transfer_direction' => $tx->transfer_direction,
            'is_inflow' => $isInflow,
            'amount' => (float) $tx->amount,
            'amount_formatted' => ($isInflow ? '+ ' : '- ').$wallet->formatAmount($tx->amount),
            'title' => $tx->title,
            'notes' => $tx->notes,
            'transaction_date' => $tx->transaction_date?->format('Y-m-d'),
            'transaction_date_human' => $tx->transaction_date?->translatedFormat('d M Y'),
            'can_delete' => $canDelete,
            'delete_url' => route('transactions.destroy', $tx),
        ];
    }

    /**
     * Format a budget limit model into a consistent JSON representation.
     *
     * @return array<string, mixed>
     */
    public function budgetLimit(BudgetLimit $limit, Wallet $wallet): array
    {
        $pct = $limit->usagePercentage();
        $remaining = $limit->remainingAmount();

        return [
            'id' => $limit->id,
            'category_id' => $limit->category_id,
            'category_name' => $limit->category?->name ?? 'Kategori',
            'category_icon' => $limit->category?->icon ?? 'tag',
            'month' => $limit->month,
            'limit_amount' => (float) $limit->limit_amount,
            'limit_formatted' => $wallet->formatAmount($limit->limit_amount),
            'spent_amount' => (float) $limit->spent_amount,
            'spent_formatted' => $wallet->formatAmount($limit->spent_amount),
            'remaining_amount' => $remaining,
            'remaining_formatted' => $wallet->formatAmount($remaining),
            'percentage' => $pct,
            'bar_width' => min(100, $pct),
            'status' => $limit->statusLevel(),
        ];
    }

    /**
     * Format an activity log model for JSON responses.
     *
     * @return array<string, mixed>
     */
    public function activityLog(ActivityLog $log): array
    {
        return [
            'id' => $log->id,
            'action' => $log->action,
            'description' => $log->description,
            'user_name' => $log->user?->name ?? 'Sistem',
            'created_at_human' => $log->created_at?->diffForHumans() ?? '',
            'created_at_exact' => $log->created_at?->format('d M Y H:i') ?? '',
        ];
    }
}

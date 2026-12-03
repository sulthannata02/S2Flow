<?php

namespace App\Services;

use App\Exceptions\DomainBusinessException;
use App\Models\ActivityLog;
use App\Models\BudgetLimit;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    /**
     * Record a new income or expense transaction atomically and update wallet balance & budget limits.
     *
     * @param  array<string, mixed>  $data
     * @return array{
     *     transaction: Transaction,
     *     wallet: Wallet,
     *     budget_limit: ?BudgetLimit,
     *     budget_warning: ?array<string, mixed>,
     *     activity_log: ActivityLog
     * }
     */
    public function record(Wallet $wallet, User $user, array $data): array
    {
        return DB::transaction(function () use ($wallet, $user, $data) {
            /** @var Wallet $lockedWallet */
            $lockedWallet = Wallet::query()
                ->whereKey($wallet->id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Category $category */
            $category = Category::query()
                ->where('id', $data['category_id'])
                ->where('wallet_id', $lockedWallet->id)
                ->where('type', $data['type'])
                ->first();

            if (! $category) {
                throw new DomainBusinessException(
                    'Kategori tidak ditemukan atau tidak sesuai dengan tipe transaksi pada dompet ini.',
                    422,
                    'category_id'
                );
            }

            $amount = round((float) $data['amount'], 2);
            $currentBalance = round((float) $lockedWallet->balance, 2);

            if ($data['type'] === 'expense' && $currentBalance < $amount) {
                throw new DomainBusinessException(
                    'Saldo dompet "'.$lockedWallet->name.'" tidak mencukupi. Saldo tersedia: '.$lockedWallet->formatAmount($currentBalance).'.',
                    422,
                    'amount'
                );
            }

            $transactionDate = Carbon::parse($data['transaction_date'])->toDateString();

            $transaction = Transaction::create([
                'wallet_id' => $lockedWallet->id,
                'user_id' => $user->id,
                'category_id' => $category->id,
                'type' => $data['type'],
                'amount' => $amount,
                'title' => trim((string) $data['title']),
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                    ? trim((string) $data['notes'])
                    : null,
                'transaction_date' => $transactionDate,
            ]);

            if ($data['type'] === 'income') {
                $lockedWallet->balance = round($currentBalance + $amount, 2);
            } else {
                $lockedWallet->balance = round($currentBalance - $amount, 2);
            }
            $lockedWallet->save();

            $budgetLimit = null;
            $budgetWarning = null;

            if ($data['type'] === 'expense') {
                $month = Carbon::parse($transactionDate)->format('Y-m');

                $budgetLimit = BudgetLimit::query()
                    ->where('wallet_id', $lockedWallet->id)
                    ->where('category_id', $category->id)
                    ->where('month', $month)
                    ->lockForUpdate()
                    ->first();

                if ($budgetLimit) {
                    $budgetLimit->spent_amount = round((float) $budgetLimit->spent_amount + $amount, 2);
                    $budgetLimit->save();
                    $budgetLimit->load('category');

                    $percentage = $budgetLimit->usagePercentage();
                    if ($percentage >= 80.0) {
                        $isExceeded = $percentage >= 100.0;
                        $budgetWarning = [
                            'triggered' => true,
                            'level' => $isExceeded ? 'exceeded' : 'warning',
                            'percentage' => $percentage,
                            'category_name' => $category->name,
                            'month' => $month,
                            'spent_formatted' => $lockedWallet->formatAmount($budgetLimit->spent_amount),
                            'limit_formatted' => $lockedWallet->formatAmount($budgetLimit->limit_amount),
                            'remaining_formatted' => $lockedWallet->formatAmount($budgetLimit->remainingAmount()),
                            'message' => $isExceeded
                                ? "Batas anggaran {$category->name} ({$month}) telah terlampaui ({$percentage}%)."
                                : "Peringatan: Anggaran {$category->name} ({$month}) telah mencapai {$percentage}% dari batas.",
                        ];
                    }
                }
            }

            $typeLabel = $data['type'] === 'income' ? 'pemasukan' : 'pengeluaran';
            $activityLog = ActivityLog::create([
                'wallet_id' => $lockedWallet->id,
                'user_id' => $user->id,
                'action' => 'transaction.created',
                'description' => "{$user->name} mencatat {$typeLabel} \"{$transaction->title}\" ({$category->name}) sebesar ".$lockedWallet->formatAmount($amount).'.',
            ]);

            return [
                'transaction' => $transaction->load(['category', 'user', 'relatedWallet']),
                'wallet' => $lockedWallet->fresh(),
                'budget_limit' => $budgetLimit,
                'budget_warning' => $budgetWarning,
                'activity_log' => $activityLog->load('user'),
            ];
        });
    }

    /**
     * Delete an income or expense transaction and revert wallet balance and budget spent amount.
     *
     * @return array{
     *     deleted_id: int,
     *     wallet: Wallet,
     *     budget_limit: ?BudgetLimit,
     *     activity_log: ActivityLog
     * }
     */
    public function delete(Transaction $transaction, User $actor): array
    {
        return DB::transaction(function () use ($transaction, $actor) {
            /** @var Transaction $lockedTx */
            $lockedTx = Transaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTx->type === 'transfer') {
                throw new DomainBusinessException(
                    'Mutasi transfer antar-dompet tidak dapat dihapus satuan untuk menjaga konsistensi saldo.',
                    422
                );
            }

            /** @var Wallet $lockedWallet */
            $lockedWallet = Wallet::query()
                ->whereKey($lockedTx->wallet_id)
                ->lockForUpdate()
                ->firstOrFail();

            $amount = round((float) $lockedTx->amount, 2);
            $currentBalance = round((float) $lockedWallet->balance, 2);
            $budgetLimit = null;

            if ($lockedTx->type === 'expense') {
                $lockedWallet->balance = round($currentBalance + $amount, 2);

                if ($lockedTx->category_id !== null) {
                    $month = Carbon::parse($lockedTx->transaction_date)->format('Y-m');
                    $budgetLimit = BudgetLimit::query()
                        ->where('wallet_id', $lockedWallet->id)
                        ->where('category_id', $lockedTx->category_id)
                        ->where('month', $month)
                        ->lockForUpdate()
                        ->first();

                    if ($budgetLimit) {
                        $budgetLimit->spent_amount = max(0.0, round((float) $budgetLimit->spent_amount - $amount, 2));
                        $budgetLimit->save();
                        $budgetLimit->load('category');
                    }
                }
            } elseif ($lockedTx->type === 'income') {
                if ($currentBalance < $amount) {
                    throw new DomainBusinessException(
                        'Saldo dompet saat ini tidak cukup untuk membatalkan pemasukan ini karena sebagian dana telah digunakan.',
                        422
                    );
                }

                $lockedWallet->balance = round($currentBalance - $amount, 2);
            }

            $lockedWallet->save();

            $deletedId = $lockedTx->id;
            $txTitle = $lockedTx->title;
            $txTypeLabel = $lockedTx->type === 'income' ? 'pemasukan' : 'pengeluaran';
            $lockedTx->delete();

            $activityLog = ActivityLog::create([
                'wallet_id' => $lockedWallet->id,
                'user_id' => $actor->id,
                'action' => 'transaction.deleted',
                'description' => "{$actor->name} menghapus transaksi {$txTypeLabel} \"{$txTitle}\" sebesar ".$lockedWallet->formatAmount($amount).'.',
            ]);

            return [
                'deleted_id' => $deletedId,
                'wallet' => $lockedWallet->fresh(),
                'budget_limit' => $budgetLimit,
                'activity_log' => $activityLog->load('user'),
            ];
        });
    }
}

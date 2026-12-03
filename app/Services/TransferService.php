<?php

namespace App\Services;

use App\Exceptions\DomainBusinessException;
use App\Models\ActivityLog;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TransferService
{
    /**
     * Execute an atomic inter-wallet balance transfer with dual ledger records.
     *
     * @param  array<string, mixed>  $data
     * @return array{
     *     from_wallet: Wallet,
     *     to_wallet: Wallet,
     *     outgoing_transaction: Transaction,
     *     incoming_transaction: Transaction
     * }
     */
    public function execute(User $user, array $data): array
    {
        $fromId = (int) $data['from_wallet_id'];
        $toId = (int) $data['to_wallet_id'];

        if ($fromId === $toId) {
            throw new DomainBusinessException(
                'Dompet tujuan harus berbeda dengan dompet asal.',
                422,
                'to_wallet_id'
            );
        }

        return DB::transaction(function () use ($user, $data, $fromId, $toId) {
            // Lock wallets in ascending ID order to avoid deadlocks under concurrent transfers.
            $orderedIds = [$fromId, $toId];
            sort($orderedIds);

            $lockedWallets = Wallet::query()
                ->whereIn('id', $orderedIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /** @var Wallet|null $fromWallet */
            $fromWallet = $lockedWallets->get($fromId);
            /** @var Wallet|null $toWallet */
            $toWallet = $lockedWallets->get($toId);

            if (! $fromWallet) {
                throw new DomainBusinessException('Dompet asal tidak ditemukan.', 422, 'from_wallet_id');
            }
            if (! $toWallet) {
                throw new DomainBusinessException('Dompet tujuan tidak ditemukan.', 422, 'to_wallet_id');
            }

            if ($fromWallet->roleFor($user) !== 'owner') {
                throw new DomainBusinessException(
                    'Hanya Owner dompet asal yang diizinkan melakukan transfer antar-dompet.',
                    403,
                    'from_wallet_id'
                );
            }

            if ($toWallet->roleFor($user) === null) {
                throw new DomainBusinessException(
                    'Anda tidak memiliki akses ke dompet tujuan yang dipilih.',
                    403,
                    'to_wallet_id'
                );
            }

            if (strtoupper($fromWallet->currency) !== strtoupper($toWallet->currency)) {
                throw new DomainBusinessException(
                    "Mata uang dompet asal ({$fromWallet->currency}) berbeda dengan dompet tujuan ({$toWallet->currency}).",
                    422,
                    'to_wallet_id'
                );
            }

            $amount = round((float) $data['amount'], 2);
            $fromBalance = round((float) $fromWallet->balance, 2);

            if ($fromBalance < $amount) {
                throw new DomainBusinessException(
                    'Saldo dompet "'.$fromWallet->name.'" tidak mencukupi untuk transfer. Saldo tersedia: '.$fromWallet->formatAmount($fromBalance).'.',
                    422,
                    'amount'
                );
            }

            $fromWallet->balance = round($fromBalance - $amount, 2);
            $toWallet->balance = round((float) $toWallet->balance + $amount, 2);
            $fromWallet->save();
            $toWallet->save();

            $transactionDate = isset($data['transaction_date']) && $data['transaction_date'] !== ''
                ? Carbon::parse($data['transaction_date'])->toDateString()
                : Carbon::today()->toDateString();

            $customTitle = isset($data['title']) && trim((string) $data['title']) !== ''
                ? trim((string) $data['title'])
                : null;
            $notes = isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null;

            $outgoing = Transaction::create([
                'wallet_id' => $fromWallet->id,
                'user_id' => $user->id,
                'category_id' => null,
                'type' => 'transfer',
                'transfer_direction' => 'out',
                'related_wallet_id' => $toWallet->id,
                'amount' => $amount,
                'title' => $customTitle ? "{$customTitle} (ke {$toWallet->name})" : "Transfer ke {$toWallet->name}",
                'notes' => $notes,
                'transaction_date' => $transactionDate,
            ]);

            $incoming = Transaction::create([
                'wallet_id' => $toWallet->id,
                'user_id' => $user->id,
                'category_id' => null,
                'type' => 'transfer',
                'transfer_direction' => 'in',
                'related_wallet_id' => $fromWallet->id,
                'amount' => $amount,
                'title' => $customTitle ? "{$customTitle} (dari {$fromWallet->name})" : "Transfer dari {$fromWallet->name}",
                'notes' => $notes,
                'transaction_date' => $transactionDate,
            ]);

            $formattedAmount = $fromWallet->formatAmount($amount);

            ActivityLog::create([
                'wallet_id' => $fromWallet->id,
                'user_id' => $user->id,
                'action' => 'transfer.out',
                'description' => "{$user->name} mentransfer {$formattedAmount} ke dompet \"{$toWallet->name}\".",
            ]);

            ActivityLog::create([
                'wallet_id' => $toWallet->id,
                'user_id' => $user->id,
                'action' => 'transfer.in',
                'description' => "{$user->name} menerima transfer {$formattedAmount} dari dompet \"{$fromWallet->name}\".",
            ]);

            return [
                'from_wallet' => $fromWallet->fresh(),
                'to_wallet' => $toWallet->fresh(),
                'outgoing_transaction' => $outgoing->load(['user', 'relatedWallet']),
                'incoming_transaction' => $incoming->load(['user', 'relatedWallet']),
            ];
        });
    }
}

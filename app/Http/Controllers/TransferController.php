<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransferRequest;
use App\Services\TransferService;
use App\Services\WalletPresenter;
use Illuminate\Http\JsonResponse;

class TransferController extends Controller
{
    public function store(
        StoreTransferRequest $request,
        TransferService $transferService,
        WalletPresenter $presenter
    ): JsonResponse {
        $result = $transferService->execute($request->user(), $request->validated());

        $fromWallet = $result['from_wallet'];
        $toWallet = $result['to_wallet'];
        $user = $request->user();

        $activeWalletId = (int) $request->input('active_wallet_id', $fromWallet->id);
        $activeWallet = $activeWalletId === $toWallet->id ? $toWallet : $fromWallet;
        $activeTx = $activeWalletId === $toWallet->id
            ? $result['incoming_transaction']
            : $result['outgoing_transaction'];

        return response()->json([
            'message' => 'Transfer saldo antar-dompet berhasil dilakukan.',
            'from_wallet' => [
                'id' => $fromWallet->id,
                'name' => $fromWallet->name,
                'balance' => (float) $fromWallet->balance,
                'balance_formatted' => $fromWallet->formatAmount($fromWallet->balance),
            ],
            'to_wallet' => [
                'id' => $toWallet->id,
                'name' => $toWallet->name,
                'balance' => (float) $toWallet->balance,
                'balance_formatted' => $toWallet->formatAmount($toWallet->balance),
            ],
            'outgoing_transaction' => $presenter->transaction($result['outgoing_transaction'], $fromWallet, $user),
            'incoming_transaction' => $presenter->transaction($result['incoming_transaction'], $toWallet, $user),
            'active_summary' => $presenter->summary($activeWallet),
            'active_transaction' => $presenter->transaction($activeTx, $activeWallet, $user),
        ], 201);
    }
}

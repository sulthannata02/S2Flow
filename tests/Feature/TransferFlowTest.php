<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_transfer_between_wallets_with_dual_ledger_entries(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $walletA = Wallet::create(['name' => 'Dompet A', 'currency' => 'IDR', 'balance' => 3000000]);
        $walletB = Wallet::create(['name' => 'Dompet B', 'currency' => 'IDR', 'balance' => 500000]);
        $walletC = Wallet::create(['name' => 'Dompet Luar', 'currency' => 'IDR', 'balance' => 1000000]);

        $walletA->users()->attach($owner->id, ['role' => 'owner']);
        $walletA->users()->attach($member->id, ['role' => 'member']);
        $walletB->users()->attach($owner->id, ['role' => 'member']); // Owner of A, member of B
        $walletC->users()->attach($member->id, ['role' => 'owner']); // Owner does not belong to C

        // Member on Wallet A cannot initiate transfer
        $this->actingAs($member)->postJson(route('wallets.transfer'), [
            'from_wallet_id' => $walletA->id,
            'to_wallet_id' => $walletB->id,
            'amount' => 100000,
        ])->assertForbidden();

        // Owner cannot transfer to Wallet C (no access)
        $this->actingAs($owner)->postJson(route('wallets.transfer'), [
            'from_wallet_id' => $walletA->id,
            'to_wallet_id' => $walletC->id,
            'amount' => 100000,
        ])->assertForbidden();

        // Owner cannot transfer more than balance
        $this->actingAs($owner)->postJson(route('wallets.transfer'), [
            'from_wallet_id' => $walletA->id,
            'to_wallet_id' => $walletB->id,
            'amount' => 9000000,
        ])->assertUnprocessable();

        // Valid transfer succeeds atomically
        $response = $this->actingAs($owner)->postJson(route('wallets.transfer'), [
            'from_wallet_id' => $walletA->id,
            'to_wallet_id' => $walletB->id,
            'amount' => 1250000,
            'title' => 'Pemindahan Kas',
        ]);

        $response->assertCreated()
            ->assertJsonPath('from_wallet.balance', 1750000)
            ->assertJsonPath('to_wallet.balance', 1750000);

        $this->assertEquals(1750000.0, (float) $walletA->fresh()->balance);
        $this->assertEquals(1750000.0, (float) $walletB->fresh()->balance);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $walletA->id,
            'type' => 'transfer',
            'transfer_direction' => 'out',
            'amount' => 1250000,
        ]);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $walletB->id,
            'type' => 'transfer',
            'transfer_direction' => 'in',
            'amount' => 1250000,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'wallet_id' => $walletA->id,
            'action' => 'transfer.out',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'wallet_id' => $walletB->id,
            'action' => 'transfer.in',
        ]);

        // Transfer transaction cannot be deleted individually
        $outTx = Transaction::where('wallet_id', $walletA->id)->where('type', 'transfer')->firstOrFail();
        $this->actingAs($owner)->deleteJson(route('transactions.destroy', $outTx))->assertUnprocessable();
    }
}

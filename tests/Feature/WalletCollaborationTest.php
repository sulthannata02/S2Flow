<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletCollaborationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_wallet_and_becomes_owner_with_zero_balance(): void
    {
        $owner = User::factory()->create();

        $response = $this->actingAs($owner)->post(route('wallets.store'), [
            'name' => 'Dompet Liburan',
            'currency' => 'IDR',
            'description' => 'Patungan liburan tim',
        ]);

        $wallet = Wallet::where('name', 'Dompet Liburan')->firstOrFail();

        $response->assertRedirect(route('wallets.show', $wallet));
        $this->assertEquals('0.00', number_format((float) $wallet->balance, 2, '.', ''));
        $this->assertEquals('owner', $wallet->roleFor($owner));
        $this->assertGreaterThanOrEqual(5, $wallet->categories()->count());
        $this->assertDatabaseHas('activity_logs', [
            'wallet_id' => $wallet->id,
            'user_id' => $owner->id,
            'action' => 'wallet.created',
        ]);
    }

    public function test_owner_can_invite_and_remove_member_but_member_cannot_perform_owner_actions(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();

        $this->actingAs($owner)->post(route('wallets.store'), [
            'name' => 'Kas Bersama',
            'currency' => 'IDR',
        ]);

        $wallet = Wallet::where('name', 'Kas Bersama')->firstOrFail();

        // Owner invites member by email
        $inviteResponse = $this->actingAs($owner)->post(route('wallets.members.store', $wallet), [
            'email' => $member->email,
            'role' => 'member',
        ]);
        $inviteResponse->assertSessionHasNoErrors();
        $this->assertEquals('member', $wallet->fresh()->roleFor($member));

        // Outsider cannot view wallet
        $this->actingAs($outsider)->get(route('wallets.show', $wallet))->assertForbidden();

        // Member can view wallet
        $this->actingAs($member)->get(route('wallets.show', $wallet))->assertOk();

        // Member cannot update/delete wallet, invite members, manage categories, or manage budgets
        $this->actingAs($member)->put(route('wallets.update', $wallet), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($member)->delete(route('wallets.destroy', $wallet))->assertForbidden();
        $this->actingAs($member)->post(route('wallets.members.store', $wallet), ['email' => $outsider->email])->assertForbidden();
        $this->actingAs($member)->post(route('wallets.categories.store', $wallet), [
            'name' => 'Baru',
            'type' => 'expense',
        ])->assertForbidden();

        $expenseCat = $wallet->categories()->where('type', 'expense')->firstOrFail();
        $this->actingAs($member)->post(route('wallets.budgets.store', $wallet), [
            'category_id' => $expenseCat->id,
            'month' => now()->format('Y-m'),
            'limit_amount' => 500000,
        ])->assertForbidden();

        // Owner can remove member
        $this->actingAs($owner)->delete(route('wallets.members.destroy', [$wallet, $member]))->assertRedirect();
        $this->assertNull($wallet->fresh()->roleFor($member));
    }
}

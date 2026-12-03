<?php

namespace Tests\Feature;

use App\Models\BudgetLimit;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionFlowTest extends TestCase
{
    use RefreshDatabase;

    private function setupWalletWithUsers(): array
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $wallet = Wallet::create([
            'name' => 'Operasional',
            'currency' => 'IDR',
            'balance' => 0,
        ]);
        $wallet->users()->attach($owner->id, ['role' => 'owner']);
        $wallet->users()->attach($member->id, ['role' => 'member']);

        $incomeCat = Category::create([
            'wallet_id' => $wallet->id,
            'name' => 'Gaji',
            'type' => 'income',
            'icon' => 'salary',
        ]);
        $expenseCat = Category::create([
            'wallet_id' => $wallet->id,
            'name' => 'Makanan',
            'type' => 'expense',
            'icon' => 'food',
        ]);

        return [$owner, $member, $wallet, $incomeCat, $expenseCat];
    }

    public function test_income_expense_budget_warning_and_delete_reversal_work_atomically(): void
    {
        [$owner, $member, $wallet, $incomeCat, $expenseCat] = $this->setupWalletWithUsers();
        $month = now()->format('Y-m');

        $budget = BudgetLimit::create([
            'wallet_id' => $wallet->id,
            'category_id' => $expenseCat->id,
            'month' => $month,
            'limit_amount' => 1000000,
            'spent_amount' => 0,
        ]);

        // 1. Income increases balance
        $resIncome = $this->actingAs($owner)->postJson(route('wallets.transactions.store', $wallet), [
            'type' => 'income',
            'category_id' => $incomeCat->id,
            'amount' => 2000000,
            'title' => 'Setoran Awal',
            'transaction_date' => now()->toDateString(),
        ]);
        $resIncome->assertCreated()
            ->assertJsonPath('wallet.balance', 2000000);

        // 2. Expense triggers 85% budget warning
        $resExpense = $this->actingAs($member)->postJson(route('wallets.transactions.store', $wallet), [
            'type' => 'expense',
            'category_id' => $expenseCat->id,
            'amount' => 850000,
            'title' => 'Belanja Dapur',
            'transaction_date' => now()->toDateString(),
        ]);

        $resExpense->assertCreated()
            ->assertJsonPath('wallet.balance', 1150000)
            ->assertJsonPath('budget_limit.spent_amount', 850000)
            ->assertJsonPath('budget_limit.percentage', 85)
            ->assertJsonPath('budget_warning.triggered', true)
            ->assertJsonPath('budget_warning.level', 'warning');

        $txId = $resExpense->json('transaction.id');

        // 3. Expense exceeding balance is rejected cleanly
        $resInsufficient = $this->actingAs($member)->postJson(route('wallets.transactions.store', $wallet), [
            'type' => 'expense',
            'category_id' => $expenseCat->id,
            'amount' => 5000000,
            'title' => 'Melebihi Saldo',
            'transaction_date' => now()->toDateString(),
        ]);
        $resInsufficient->assertUnprocessable();
        $this->assertEquals(1150000.0, (float) $wallet->fresh()->balance);

        // 4. Filter endpoint returns matching rows
        $resFilter = $this->actingAs($member)->getJson(route('wallets.transactions.filter', [
            'wallet' => $wallet,
            'type' => 'expense',
            'q' => 'Dapur',
        ]));
        $resFilter->assertOk()->assertJsonPath('count', 1);

        // 5. Deleting expense reverts wallet balance and budget spent_amount
        $resDelete = $this->actingAs($member)->deleteJson(route('transactions.destroy', $txId));
        $resDelete->assertOk()
            ->assertJsonPath('wallet.balance', 2000000)
            ->assertJsonPath('budget_limit.spent_amount', 0);

        $this->assertDatabaseMissing('transactions', ['id' => $txId]);
        $this->assertEquals(0.0, (float) $budget->fresh()->spent_amount);
    }

    public function test_member_cannot_delete_another_users_transaction(): void
    {
        [$owner, $member, $wallet, $incomeCat] = $this->setupWalletWithUsers();

        $tx = Transaction::create([
            'wallet_id' => $wallet->id,
            'user_id' => $owner->id,
            'category_id' => $incomeCat->id,
            'type' => 'income',
            'amount' => 500000,
            'title' => 'Setoran Owner',
            'transaction_date' => now()->toDateString(),
        ]);
        $wallet->update(['balance' => 500000]);

        $this->actingAs($member)
            ->deleteJson(route('transactions.destroy', $tx))
            ->assertForbidden();

        $this->actingAs($owner)
            ->deleteJson(route('transactions.destroy', $tx))
            ->assertOk()
            ->assertJsonPath('wallet.balance', 0);
    }
}

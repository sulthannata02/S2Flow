<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;

class WalletPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, Wallet $wallet): bool
    {
        return $wallet->roleFor($user) !== null;
    }

    public function update(User $user, Wallet $wallet): bool
    {
        return $wallet->roleFor($user) === 'owner';
    }

    public function delete(User $user, Wallet $wallet): bool
    {
        return $wallet->roleFor($user) === 'owner';
    }

    public function manageMembers(User $user, Wallet $wallet): bool
    {
        return $wallet->roleFor($user) === 'owner';
    }

    public function manageBudget(User $user, Wallet $wallet): bool
    {
        return $wallet->roleFor($user) === 'owner';
    }

    public function manageCategories(User $user, Wallet $wallet): bool
    {
        return $wallet->roleFor($user) === 'owner';
    }

    public function recordTransaction(User $user, Wallet $wallet): bool
    {
        return $wallet->roleFor($user) !== null;
    }

    public function deleteTransaction(User $user, Wallet $wallet, Transaction $transaction): bool
    {
        $role = $wallet->roleFor($user);
        if ($role === 'owner') {
            return true;
        }

        return $role !== null && (int) $transaction->user_id === (int) $user->id;
    }

    public function transfer(User $user, Wallet $wallet): bool
    {
        return $wallet->roleFor($user) === 'owner';
    }

    public function viewReports(User $user, Wallet $wallet): bool
    {
        return $wallet->roleFor($user) === 'owner';
    }
}

<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BudgetLimitController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('wallets.index')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Wallets & Collaboration
    Route::get('/wallets', [WalletController::class, 'index'])->name('wallets.index');
    Route::post('/wallets', [WalletController::class, 'store'])->name('wallets.store');
    Route::post('/wallets/transfer', [TransferController::class, 'store'])->name('wallets.transfer');
    Route::get('/wallets/{wallet}', [WalletController::class, 'show'])->name('wallets.show');
    Route::put('/wallets/{wallet}', [WalletController::class, 'update'])->name('wallets.update');
    Route::delete('/wallets/{wallet}', [WalletController::class, 'destroy'])->name('wallets.destroy');

    Route::post('/wallets/{wallet}/members', [WalletController::class, 'inviteMember'])->name('wallets.members.store');
    Route::delete('/wallets/{wallet}/members/{member}', [WalletController::class, 'removeMember'])->name('wallets.members.destroy');

    // Categories CRUD
    Route::post('/wallets/{wallet}/categories', [CategoryController::class, 'store'])->name('wallets.categories.store');
    Route::put('/wallets/{wallet}/categories/{category}', [CategoryController::class, 'update'])->name('wallets.categories.update');
    Route::delete('/wallets/{wallet}/categories/{category}', [CategoryController::class, 'destroy'])->name('wallets.categories.destroy');

    // Budget Limits CRUD
    Route::post('/wallets/{wallet}/budgets', [BudgetLimitController::class, 'store'])->name('wallets.budgets.store');
    Route::delete('/wallets/{wallet}/budgets/{budgetLimit}', [BudgetLimitController::class, 'destroy'])->name('wallets.budgets.destroy');

    // Real-time AJAX Transaction Endpoints
    Route::post('/wallets/{wallet}/transactions', [TransactionController::class, 'store'])->name('wallets.transactions.store');
    Route::get('/wallets/{wallet}/transactions/filter', [TransactionController::class, 'filter'])->name('wallets.transactions.filter');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
});

<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\BudgetLimit;
use App\Models\Category;
use App\Models\User;
use App\Models\Wallet;
use App\Services\TransactionService;
use App\Services\TransferService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::create([
            'name' => 'Raka Pratama',
            'email' => 'owner@s2flow.test',
            'password' => 'password',
        ]);

        $member = User::create([
            'name' => 'Nadia Putri',
            'email' => 'member@s2flow.test',
            'password' => 'password',
        ]);

        User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@s2flow.test',
            'password' => 'password',
        ]);

        $txService = app(TransactionService::class);
        $transferService = app(TransferService::class);
        $currentMonth = now()->format('Y-m');
        $today = now()->toDateString();

        // 1. Wallet: Operasional Keluarga (Raka = Owner, Nadia = Member)
        $familyWallet = Wallet::create([
            'name' => 'Operasional Keluarga',
            'currency' => 'IDR',
            'balance' => 0,
            'description' => 'Dompet bersama untuk kebutuhan rutin bulanan, belanja dapur, dan tagihan rumah.',
        ]);
        $familyWallet->users()->attach($owner->id, ['role' => 'owner']);
        $familyWallet->users()->attach($member->id, ['role' => 'member']);

        $catIncomeSalary = Category::create(['wallet_id' => $familyWallet->id, 'name' => 'Gaji Bulanan', 'type' => 'income', 'icon' => 'salary']);
        $catIncomeDeposit = Category::create(['wallet_id' => $familyWallet->id, 'name' => 'Setoran Anggota', 'type' => 'income', 'icon' => 'gift']);
        $catFood = Category::create(['wallet_id' => $familyWallet->id, 'name' => 'Makanan & Minuman', 'type' => 'expense', 'icon' => 'food']);
        $catTransport = Category::create(['wallet_id' => $familyWallet->id, 'name' => 'Transportasi', 'type' => 'expense', 'icon' => 'transport']);
        $catBills = Category::create(['wallet_id' => $familyWallet->id, 'name' => 'Tagihan & Utilitas', 'type' => 'expense', 'icon' => 'bills']);

        BudgetLimit::create([
            'wallet_id' => $familyWallet->id,
            'category_id' => $catFood->id,
            'month' => $currentMonth,
            'limit_amount' => 2500000,
            'spent_amount' => 0,
        ]);

        BudgetLimit::create([
            'wallet_id' => $familyWallet->id,
            'category_id' => $catTransport->id,
            'month' => $currentMonth,
            'limit_amount' => 1200000,
            'spent_amount' => 0,
        ]);

        $txService->record($familyWallet, $owner, [
            'type' => 'income',
            'category_id' => $catIncomeSalary->id,
            'amount' => 12500000,
            'title' => 'Setoran Anggaran Awal Bulan',
            'notes' => 'Alokasi dana operasional bulan berjalan',
            'transaction_date' => now()->startOfMonth()->toDateString(),
        ]);

        $txService->record($familyWallet, $member, [
            'type' => 'income',
            'category_id' => $catIncomeDeposit->id,
            'amount' => 2500000,
            'title' => 'Kontribusi Nadia',
            'notes' => 'Patungan kebutuhan rumah',
            'transaction_date' => now()->startOfMonth()->addDay()->toDateString(),
        ]);

        $txService->record($familyWallet, $member, [
            'type' => 'expense',
            'category_id' => $catFood->id,
            'amount' => 1450000,
            'title' => 'Belanja Bahan Pokok Mingguan',
            'notes' => 'Beras, sayur, protein, dan keperluan dapur',
            'transaction_date' => $today,
        ]);

        // Brings food budget to 2,125,000 / 2,500,000 = 85% (warning threshold >= 80%)
        $txService->record($familyWallet, $owner, [
            'type' => 'expense',
            'category_id' => $catFood->id,
            'amount' => 675000,
            'title' => 'Makan Malam Bersama Keluarga',
            'notes' => null,
            'transaction_date' => $today,
        ]);

        $txService->record($familyWallet, $member, [
            'type' => 'expense',
            'category_id' => $catTransport->id,
            'amount' => 420000,
            'title' => 'BBM & Tol Mingguan',
            'notes' => null,
            'transaction_date' => $today,
        ]);

        $txService->record($familyWallet, $owner, [
            'type' => 'expense',
            'category_id' => $catBills->id,
            'amount' => 890000,
            'title' => 'Listrik & Internet Rumah',
            'notes' => 'Tagihan otomatis bulanan',
            'transaction_date' => $today,
        ]);

        // 2. Wallet: Dana Darurat (Raka = Owner)
        $reserveWallet = Wallet::create([
            'name' => 'Dana Darurat & Tabungan',
            'currency' => 'IDR',
            'balance' => 0,
            'description' => 'Dompet cadangan likuid dan tujuan transfer dana sisa bulanan.',
        ]);
        $reserveWallet->users()->attach($owner->id, ['role' => 'owner']);
        $reserveWallet->users()->attach($member->id, ['role' => 'member']);

        $catReserveIn = Category::create(['wallet_id' => $reserveWallet->id, 'name' => 'Simpanan Rutin', 'type' => 'income', 'icon' => 'salary']);
        Category::create(['wallet_id' => $reserveWallet->id, 'name' => 'Penarikan Darurat', 'type' => 'expense', 'icon' => 'health']);

        $txService->record($reserveWallet, $owner, [
            'type' => 'income',
            'category_id' => $catReserveIn->id,
            'amount' => 5000000,
            'title' => 'Saldo Awal Dana Darurat',
            'notes' => null,
            'transaction_date' => now()->startOfMonth()->toDateString(),
        ]);

        // Transfer Rp 1.500.000 from Operasional Keluarga -> Dana Darurat
        $transferService->execute($owner, [
            'from_wallet_id' => $familyWallet->id,
            'to_wallet_id' => $reserveWallet->id,
            'amount' => 1500000,
            'title' => 'Sisihan Dana Cadangan',
            'notes' => 'Pemindahan dana rutin ke dompet tabungan',
            'transaction_date' => $today,
        ]);

        // 3. Wallet: Kas Proyek Studio (Nadia = Owner, Raka = Member)
        $studioWallet = Wallet::create([
            'name' => 'Kas Proyek Studio',
            'currency' => 'IDR',
            'balance' => 0,
            'description' => 'Anggaran produksi desain & operasional proyek kolaborasi.',
        ]);
        $studioWallet->users()->attach($member->id, ['role' => 'owner']);
        $studioWallet->users()->attach($owner->id, ['role' => 'member']);

        $studioIn = Category::create(['wallet_id' => $studioWallet->id, 'name' => 'Termin Klien', 'type' => 'income', 'icon' => 'salary']);
        $studioOut = Category::create(['wallet_id' => $studioWallet->id, 'name' => 'Perangkat & Lisensi', 'type' => 'expense', 'icon' => 'bills']);

        $txService->record($studioWallet, $member, [
            'type' => 'income',
            'category_id' => $studioIn->id,
            'amount' => 8000000,
            'title' => 'DP Proyek Website Q4',
            'notes' => 'Pembayaran termin pertama 50%',
            'transaction_date' => $today,
        ]);

        $txService->record($studioWallet, $owner, [
            'type' => 'expense',
            'category_id' => $studioOut->id,
            'amount' => 750000,
            'title' => 'Sewa Cloud Server & Domain',
            'notes' => null,
            'transaction_date' => $today,
        ]);

        ActivityLog::create([
            'wallet_id' => $familyWallet->id,
            'user_id' => $owner->id,
            'action' => 'member.invited',
            'description' => "{$owner->name} mengundang {$member->name} sebagai member.",
        ]);
    }
}

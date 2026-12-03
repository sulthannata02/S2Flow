# S2Flow — Collaborative Wallet & Budget Tracker

**S2Flow** adalah aplikasi manajemen keuangan kolaboratif berbasis web yang dirancang untuk mengelola dompet bersama (*shared wallet*), mengatur hak akses anggota, mencatat arus kas (*cash flow*), melakukan transfer antar-dompet, serta memantau batas anggaran (*budget limit*) secara *real-time* tanpa *reload* halaman.

---

## 1. Tech Stack & Arsitektur Kode

* **Backend Framework:** Laravel 11
* **Database:** MySQL / PostgreSQL
* **Frontend:** Blade Template + Vanilla JavaScript (`Fetch API` untuk AJAX)
* **Arsitektur Sistem:**
  * **MVC Standar:** Untuk operasi CRUD sederhana (Autentikasi, Manajemen Kategori).
  * **Form Request (`app/Http/Requests`):** Pemisahan aturan validasi input agar Controller tetap ramping.
  * **Service Layer (`app/Services`):** Menangani logika bisnis inti, kalkulasi saldo, pembaruan limit anggaran, dan integritas `DB::transaction`.
  * **External AJAX (`public/js`):** Pemisahan total antara markup HTML (Blade) dan manipulasi DOM (JavaScript) menggunakan atribut `data-*` dan `<meta name="csrf-token">`.

---

## 2. Role & Hak Akses (Authorization)

Setiap pengguna dapat tergabung dalam banyak dompet (*Many-to-Many*), dengan peran spesifik pada masing-masing dompet:

| Role | Hak Akses |
| :--- | :--- |
| **Owner** | Membuat/menghapus dompet, mengundang/mengeluarkan anggota, mengatur *Budget Limit*, mencatat transaksi, melakukan transfer saldo, melihat laporan & log aktivitas. |
| **Member** | Mencatat pemasukan/pengeluaran, melihat riwayat mutasi, melihat status sisa *Budget Limit*. Tidak dapat menghapus dompet, mengeluarkan anggota, atau mengubah limit anggaran. |

---

## 3. Struktur Database & Relasi (ERD)

### Tabel Utama
1. **`users`**: `id`, `name`, `email`, `password`
2. **`wallets`**: `id`, `name`, `currency`, `balance` (decimal), `description`
3. **`wallet_user` (Pivot Table)**: `id`, `wallet_id`, `user_id`, `role` (`owner` | `member`)
4. **`categories`**: `id`, `wallet_id`, `name`, `type` (`income` | `expense`), `icon`
5. **`transactions`**: `id`, `wallet_id`, `user_id`, `category_id`, `type` (`income` | `expense` | `transfer`), `amount`, `title`, `notes`, `transaction_date`
6. **`budget_limits`**: `id`, `wallet_id`, `category_id`, `month` (YYYY-MM), `limit_amount`, `spent_amount`
7. **`activity_logs`**: `id`, `wallet_id`, `user_id`, `action`, `description`, `created_at`

### Relasi Model
* `User` $\leftrightarrow$ `Wallet`: `belongsToMany` (via `wallet_user` dengan `withPivot('role')`)
* `Wallet` $\rightarrow$ `Transaction`: `hasMany`
* `Wallet` $\rightarrow$ `BudgetLimit`: `hasMany`
* `Transaction` $\rightarrow$ `Category` & `User`: `belongsTo`

---

## 4. Alur Bisnis Utama (Business Flows)

### A. Manajemen Dompet & Kolaborasi
1. User membuat dompet baru $\rightarrow$ Sistem otomatis mendaftarkan pembuat sebagai `owner` di tabel pivot `wallet_user` dengan saldo awal `0`.
2. `Owner` mengundang user lain melalui email $\rightarrow$ Sistem memvalidasi akun terdaftar $\rightarrow$ Menambahkan user ke `wallet_user` sebagai `member` $\rightarrow$ Mencatat di `activity_logs`.

### B. Pencatatan Transaksi & Kalkulasi Budget (`TransactionService`)
Saat user mencatat pemasukan atau pengeluaran baru:
1. Validasi input melalui `StoreTransactionRequest`.
2. Jalankan `DB::transaction` di dalam `TransactionService::record()`:
   * Simpan record baru ke tabel `transactions`.
   * **Jika `income`:** Tambahkan `balance` pada tabel `wallets`.
   * **Jika `expense`:**
     * Pastikan `balance` mencukupi (lempar *Exception* jika saldo tidak cukup).
     * Kurangi `balance` pada tabel `wallets`.
     * Cek apakah kategori terkait memiliki `budget_limits` pada bulan berjalan $\rightarrow$ Jika ada, tambahkan `spent_amount`.
     * Evaluasi ambang batas anggaran (jika `spent_amount >= 80%` dari `limit_amount`, sertakan *warning flag* pada response JSON).
   * Catat aktivitas ke `activity_logs`.

### C. Transfer Antar-Dompet (`TransferService`)
Saat `Owner` memindahkan dana dari **Dompet A** ke **Dompet B**:
1. Validasi user memiliki akses ke kedua dompet dan saldo Dompet A mencukupi.
2. Jalankan `DB::transaction` di dalam `TransferService::execute()`:
   * Kurangi `balance` Dompet A sebesar nominal transfer.
   * Tambah `balance` Dompet B sebesar nominal transfer.
   * Buat 2 catatan mutasi di tabel `transactions` (1 keluar dari Dompet A, 1 masuk ke Dompet B) dengan tipe `transfer`.
   * Catat di `activity_logs`.

### D. Pembatalan / Hapus Transaksi (`TransactionService::delete()`)
1. Jalankan `DB::transaction`:
   * Kembalikan saldo `wallets` (tambah kembali jika sebelumnya `expense`, kurangi jika sebelumnya `income`).
   * Kurangi kembali `spent_amount` pada `budget_limits` jika transaksi yang dihapus adalah `expense`.
   * Hapus data transaksi dan catat di `activity_logs`.

---

## 5. Rancangan Endpoint & Interaksi AJAX

Seluruh interaksi di halaman detail dompet berjalan secara asinkron menggunakan file JavaScript eksternal di `public/js/`.

| Fitur | Method & Route | Controller & Service | Interaksi Frontend (`public/js/wallet-detail.js`) |
| :--- | :--- | :--- | :--- |
| **Tambah Transaksi** | `POST /wallets/{wallet}/transactions` | `TransactionController@store` $\rightarrow$ `TransactionService` | Submit form modal via `fetch()`, update angka saldo, update *progress bar* budget, sisipkan baris baru di tabel mutasi. |
| **Filter Mutasi** | `GET /wallets/{wallet}/transactions/filter` | `TransactionController@filter` | Trigger saat dropdown kategori/tipe/tanggal berubah, render ulang isi `<tbody>` dari JSON. |
| **Hapus Transaksi** | `DELETE /transactions/{transaction}` | `TransactionController@destroy` $\rightarrow$ `TransactionService` | Klik tombol hapus $\rightarrow$ konfirmasi $\rightarrow$ `fetch()` method `DELETE`, hapus elemen baris `<tr>` dari DOM & update saldo. |
| **Transfer Saldo** | `POST /wallets/transfer` | `TransferController@store` $\rightarrow$ `TransferService` | Submit modal transfer via `fetch()`, perbarui saldo dompet aktif tanpa refresh. |

---

## 6. Struktur Folder Target

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── WalletController.php
│   │   ├── TransactionController.php
│   │   └── TransferController.php
│   └── Requests/
│       ├── StoreTransactionRequest.php
│       └── StoreTransferRequest.php
├── Models/
│   ├── Wallet.php
│   ├── Transaction.php
│   ├── Category.php
│   ├── BudgetLimit.php
│   └── ActivityLog.php
├── Policies/
│   └── WalletPolicy.php
└── Services/
    ├── TransactionService.php
    └── TransferService.php

public/
└── js/
    ├── wallet-detail.js
    └── wallet-transfer.js

resources/
└── views/
    ├── layouts/
    │   └── app.blade.php
    └── wallets/
        ├── index.blade.php
        └── show.blade.php
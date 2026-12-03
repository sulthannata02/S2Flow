@extends('layouts.app')

@section('title', 'Semua Dompet — S2Flow')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Dompet Kolaboratif</h1>
        <p class="page-subtitle">
            Kelola saldo bersama, pantau arus kas, dan atur peran anggota untuk setiap dompet Anda.
        </p>
    </div>
    <div class="header-actions">
        @if ($ownerWallets->isNotEmpty() && $wallets->count() > 1)
            <button type="button" class="btn btn-secondary" data-modal-open="transfer-modal">
                <x-icon name="transfer" class="icon-sm" />
                <span>Transfer Antar-Dompet</span>
            </button>
        @endif
        <button type="button" class="btn btn-primary" data-modal-open="create-wallet-modal">
            <x-icon name="plus" class="icon-sm" />
            <span>Buat Dompet Baru</span>
        </button>
    </div>
</div>

@php
    $ownerCount = $wallets->filter(fn($w) => $w->pivot->role === 'owner')->count();
    $memberCount = $wallets->filter(fn($w) => $w->pivot->role === 'member')->count();
    $primaryCurrency = $currencyTotals->first();
@endphp

<section class="kpi-strip" aria-label="Ringkasan dompet">
    <div class="kpi-cell kpi-cell-accent">
        <div class="kpi-label">
            Total Saldo {{ $primaryCurrency ? '('.$primaryCurrency['currency'].')' : '(IDR)' }}
        </div>
        <div class="kpi-value tabular" data-total-primary-balance>
            {{ $primaryCurrency ? $primaryCurrency['formatted'] : 'Rp 0' }}
        </div>
        <div class="kpi-meta">
            {{ $currencyTotals->count() > 1 ? 'Ditambah '.($currencyTotals->count() - 1).' mata uang lain' : 'Akumulasi dompet aktif' }}
        </div>
    </div>

    <div class="kpi-cell">
        <div class="kpi-label">Total Dompet</div>
        <div class="kpi-value tabular">{{ $wallets->count() }}</div>
        <div class="kpi-meta">Terdaftar di akun Anda</div>
    </div>

    <div class="kpi-cell">
        <div class="kpi-label">Sebagai Owner</div>
        <div class="kpi-value tabular">{{ $ownerCount }}</div>
        <div class="kpi-meta">Akses penuh anggota, budget &amp; transfer</div>
    </div>

    <div class="kpi-cell">
        <div class="kpi-label">Sebagai Member</div>
        <div class="kpi-value tabular">{{ $memberCount }}</div>
        <div class="kpi-meta">Akses catat transaksi &amp; lihat mutasi</div>
    </div>
</section>

@if ($wallets->isEmpty())
    <div class="surface-panel">
        <div class="empty-state">
            <div class="empty-state-icon">
                <x-icon name="wallet" class="icon-lg" />
            </div>
            <h2 class="empty-state-title">Belum Ada Dompet Kolaboratif</h2>
            <p class="empty-state-copy">
                Buat dompet pertama Anda untuk mulai mencatat pemasukan, pengeluaran, mengatur batas anggaran bulanan, dan mengundang anggota tim atau keluarga.
            </p>
            <button type="button" class="btn btn-primary" data-modal-open="create-wallet-modal">
                <x-icon name="plus" class="icon-sm" />
                <span>Buat Dompet Pertama</span>
            </button>
        </div>
    </div>
@else
    <section class="wallet-grid" aria-label="Daftar dompet">
        @foreach ($wallets as $wallet)
            @php
                $isOwner = $wallet->pivot->role === 'owner';
            @endphp
            <article class="wallet-tile">
                <div>
                    <div class="wallet-tile-top">
                        <div>
                            <h2 class="wallet-tile-name">{{ $wallet->name }}</h2>
                            <p class="wallet-tile-desc">
                                {{ $wallet->description ?: 'Dompet kolaboratif tanpa deskripsi tambahan.' }}
                            </p>
                        </div>
                        <span class="badge {{ $isOwner ? 'badge-owner' : 'badge-member' }}">
                            {{ $isOwner ? 'Owner' : 'Member' }}
                        </span>
                    </div>
                </div>

                <div class="wallet-balance-block">
                    <div class="wallet-balance-label">Saldo Saat Ini ({{ $wallet->currency }})</div>
                    <div class="wallet-balance-figure tabular" data-wallet-card-balance="{{ $wallet->id }}">
                        {{ $wallet->formatAmount($wallet->balance) }}
                    </div>
                </div>

                <div class="wallet-tile-footer">
                    <span>{{ $wallet->users_count }} anggota &middot; {{ $wallet->transactions_count }} mutasi</span>
                    <a href="{{ route('wallets.show', $wallet) }}" class="btn btn-sm btn-secondary">
                        Buka Detail
                    </a>
                </div>
            </article>
        @endforeach
    </section>
@endif

{{-- Modal Buat Dompet Baru --}}
<div class="modal-backdrop" id="create-wallet-modal" hidden role="dialog" aria-modal="true" aria-labelledby="create-wallet-title">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title" id="create-wallet-title">Buat Dompet Kolaboratif Baru</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup">
                <x-icon name="x" />
            </button>
        </div>
        <form method="POST" action="{{ route('wallets.store') }}">
            @csrf
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="wallet-name">Nama Dompet</label>
                    <input class="form-control" id="wallet-name" type="text" name="name" required maxlength="120" placeholder="Contoh: Operasional Rumah Tangga">
                </div>

                <div class="form-group">
                    <label class="form-label" for="wallet-currency">Mata Uang</label>
                    <select class="form-control" id="wallet-currency" name="currency" required>
                        <option value="IDR" selected>IDR — Rupiah Indonesia (Rp)</option>
                        <option value="USD">USD — US Dollar ($)</option>
                        <option value="SGD">SGD — Singapore Dollar (S$)</option>
                        <option value="EUR">EUR — Euro (€)</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="wallet-description">Deskripsi (Opsional)</label>
                    <textarea class="form-control" id="wallet-description" name="description" rows="3" maxlength="500" placeholder="Tujuan penggunaan dompet bersama ini..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Dompet</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Transfer Antar-Dompet --}}
@if ($ownerWallets->isNotEmpty() && $wallets->count() > 1)
<div class="modal-backdrop" id="transfer-modal" hidden role="dialog" aria-modal="true" aria-labelledby="transfer-modal-title">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title" id="transfer-modal-title">Transfer Saldo Antar-Dompet</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup">
                <x-icon name="x" />
            </button>
        </div>
        <form id="transfer-form" data-transfer-form data-transfer-url="{{ route('wallets.transfer') }}">
            <div class="modal-body">
                <div class="alert alert-error" data-transfer-error hidden role="alert">
                    <x-icon name="alert" />
                    <span data-transfer-error-text></span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="transfer-from-wallet">Dompet Asal (Khusus Owner)</label>
                    <select class="form-control" id="transfer-from-wallet" name="from_wallet_id" required>
                        @foreach ($ownerWallets as $ow)
                            <option value="{{ $ow->id }}" data-currency="{{ $ow->currency }}" data-balance="{{ $ow->balance }}" data-balance-formatted="{{ $ow->formatAmount($ow->balance) }}">
                                {{ $ow->name }} ({{ $ow->formatAmount($ow->balance) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="transfer-to-wallet">Dompet Tujuan</label>
                    <select class="form-control" id="transfer-to-wallet" name="to_wallet_id" required>
                        @foreach ($wallets as $w)
                            <option value="{{ $w->id }}" data-currency="{{ $w->currency }}">
                                {{ $w->name }} ({{ $w->currency }} — {{ $w->formatAmount($w->balance) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label class="form-label" for="transfer-amount">Nominal Transfer</label>
                        <input class="form-control tabular" id="transfer-amount" type="number" step="0.01" min="0.01" name="amount" required placeholder="0">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="transfer-date">Tanggal Transfer</label>
                        <input class="form-control tabular" id="transfer-date" type="date" name="transaction_date" value="{{ now()->format('Y-m-d') }}">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="transfer-title">Judul / Keterangan Singkat (Opsional)</label>
                    <input class="form-control" id="transfer-title" type="text" name="title" maxlength="160" placeholder="Contoh: Top-up Dana Darurat">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="transfer-notes">Catatan (Opsional)</label>
                    <textarea class="form-control" id="transfer-notes" name="notes" rows="2" maxlength="1000"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary" data-transfer-submit>Proses Transfer</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
    <script defer src="{{ asset('js/wallet-transfer.js') }}"></script>
@endpush

@extends('layouts.app')

@section('title', $wallet->name.' — S2Flow')

@section('content')
@php
    $categoriesPayload = $wallet->categories->map(fn($c) => [
        'id' => $c->id,
        'name' => $c->name,
        'type' => $c->type,
        'icon' => $c->icon,
    ])->values();
@endphp

<div data-wallet-detail
     data-wallet-id="{{ $wallet->id }}"
     data-store-url="{{ route('wallets.transactions.store', $wallet) }}"
     data-filter-url="{{ route('wallets.transactions.filter', $wallet) }}"
     data-categories='@json($categoriesPayload)'>

    <a href="{{ route('wallets.index') }}" class="breadcrumb-link">
        <x-icon name="arrow-left" class="icon-sm" />
        <span>Kembali ke Semua Dompet</span>
    </a>

    <div class="page-header">
        <div>
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
                <h1 class="page-title">{{ $wallet->name }}</h1>
                <span class="badge {{ $isOwner ? 'badge-owner' : 'badge-member' }}">
                    {{ $isOwner ? 'Owner' : 'Member' }}
                </span>
                <span class="badge badge-member">{{ $wallet->currency }}</span>
            </div>
            @if ($wallet->description)
                <p class="page-subtitle">{{ $wallet->description }}</p>
            @endif
        </div>

        <div class="header-actions">
            @if ($isOwner && $transferDestinations->isNotEmpty())
                <button type="button" class="btn btn-secondary" data-modal-open="transfer-modal">
                    <x-icon name="transfer" class="icon-sm" />
                    <span>Transfer Dana</span>
                </button>
            @endif
            @if ($isOwner)
                <button type="button" class="btn btn-secondary" data-modal-open="wallet-settings-modal">
                    <x-icon name="settings" class="icon-sm" />
                    <span>Pengaturan</span>
                </button>
            @endif
            <button type="button" class="btn btn-primary" data-modal-open="transaction-modal">
                <x-icon name="plus" class="icon-sm" />
                <span>Catat Transaksi</span>
            </button>
        </div>
    </div>

    <div class="alert alert-warning" id="budget-warning-banner" hidden role="alert">
        <x-icon name="alert" />
        <div style="flex: 1;" id="budget-warning-banner-text"></div>
        <button type="button" class="btn btn-sm btn-ghost" id="budget-warning-dismiss" aria-label="Tutup peringatan">
            <x-icon name="x" class="icon-sm" />
        </button>
    </div>

    <section class="kpi-strip" aria-label="Ringkasan saldo dompet">
        <div class="kpi-cell kpi-cell-accent">
            <div class="kpi-label">Saldo Dompet</div>
            <div class="kpi-value tabular" data-wallet-balance>{{ $summary['balance_formatted'] }}</div>
            <div class="kpi-meta">{{ $wallet->users->count() }} kolaborator aktif</div>
        </div>

        <div class="kpi-cell">
            <div class="kpi-label">Total Arus Masuk</div>
            <div class="kpi-value tabular" style="color: var(--state-income);" data-summary-income>
                {{ $summary['total_income_formatted'] }}
            </div>
            <div class="kpi-meta">Pemasukan &amp; transfer masuk</div>
        </div>

        <div class="kpi-cell">
            <div class="kpi-label">Total Arus Keluar</div>
            <div class="kpi-value tabular" style="color: var(--state-expense);" data-summary-expense>
                {{ $summary['total_expense_formatted'] }}
            </div>
            <div class="kpi-meta">Pengeluaran &amp; transfer keluar</div>
        </div>

        <div class="kpi-cell">
            <div class="kpi-label">Arus Kas Bersih</div>
            <div class="kpi-value tabular" data-summary-net>{{ $summary['net_flow_formatted'] }}</div>
            <div class="kpi-meta"><span data-summary-count>{{ $summary['transaction_count'] }}</span> total mutasi</div>
        </div>
    </section>

    <div class="workspace-split">
        {{-- Left Main Panel: Transactions, Members, Categories, Reports/Activity --}}
        <section class="surface-panel" data-tab-group>
            <div class="tab-bar" role="tablist">
                <button type="button" class="tab-btn is-active" role="tab" aria-selected="true" data-tab-target="tab-transactions">
                    Mutasi Transaksi
                </button>
                <button type="button" class="tab-btn" role="tab" aria-selected="false" data-tab-target="tab-members">
                    Anggota ({{ $wallet->users->count() }})
                </button>
                <button type="button" class="tab-btn" role="tab" aria-selected="false" data-tab-target="tab-categories">
                    Kategori ({{ $wallet->categories->count() }})
                </button>
                @if ($isOwner)
                    <button type="button" class="tab-btn" role="tab" aria-selected="false" data-tab-target="tab-reports">
                        Laporan &amp; Log Aktivitas
                    </button>
                @endif
            </div>

            {{-- Tab 1: Mutasi Transaksi --}}
            <div class="tab-panel" id="tab-transactions" data-tab-panel>
                <form class="filter-bar" id="transactions-filter-form" autocomplete="off">
                    <input type="search" class="form-control form-control-sm" id="filter-search" name="q" placeholder="Cari judul atau catatan..." aria-label="Cari transaksi">

                    <select class="form-control form-control-sm" id="filter-type" name="type" aria-label="Filter tipe transaksi">
                        <option value="">Semua Tipe</option>
                        <option value="income">Pemasukan</option>
                        <option value="expense">Pengeluaran</option>
                        <option value="transfer">Transfer</option>
                    </select>

                    <select class="form-control form-control-sm" id="filter-category" name="category_id" aria-label="Filter kategori">
                        <option value="">Semua Kategori</option>
                        @foreach ($wallet->categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->type === 'income' ? 'Masuk' : 'Keluar' }})</option>
                        @endforeach
                    </select>

                    <input type="date" class="form-control form-control-sm tabular" id="filter-start-date" name="start_date" aria-label="Tanggal mulai">
                    <input type="date" class="form-control form-control-sm tabular" id="filter-end-date" name="end_date" aria-label="Tanggal akhir">

                    <button type="button" class="btn btn-sm btn-secondary" id="filter-reset">Reset</button>
                </form>

                <div class="table-scroll">
                    <table class="ledger-table" id="transactions-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Transaksi</th>
                                <th>Kategori</th>
                                <th>Pencatat</th>
                                <th style="text-align: right;">Nominal</th>
                                <th style="text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="transactions-tbody">
                            @forelse ($serializedTransactions as $tx)
                                <tr data-tx-row="{{ $tx['id'] }}">
                                    <td class="tabular" style="white-space: nowrap; color: var(--text-secondary);">
                                        {{ $tx['transaction_date_human'] }}
                                    </td>
                                    <td>
                                        <div class="tx-title">{{ $tx['title'] }}</div>
                                        @if ($tx['notes'])
                                            <div class="tx-notes">{{ $tx['notes'] }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="tx-cat-cell">
                                            <x-icon :name="$tx['category_icon']" class="icon-sm" />
                                            <span>{{ $tx['category_name'] }}</span>
                                        </span>
                                    </td>
                                    <td style="color: var(--text-secondary);">{{ $tx['user_name'] }}</td>
                                    <td style="text-align: right; white-space: nowrap;" class="tabular {{ $tx['is_inflow'] ? 'amount-inflow' : 'amount-outflow' }}">
                                        {{ $tx['amount_formatted'] }}
                                    </td>
                                    <td style="text-align: right;">
                                        @if ($tx['can_delete'])
                                            <button type="button"
                                                    class="btn btn-sm btn-ghost"
                                                    data-delete-transaction="{{ $tx['id'] }}"
                                                    data-delete-url="{{ $tx['delete_url'] }}"
                                                    data-tx-title="{{ $tx['title'] }}"
                                                    aria-label="Hapus transaksi {{ $tx['title'] }}">
                                                <x-icon name="trash" class="icon-sm" />
                                            </button>
                                        @else
                                            <span style="font-size: 12px; color: var(--text-muted);">&mdash;</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr data-empty-row>
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <div class="empty-state-icon">
                                                <x-icon name="clock" class="icon-lg" />
                                            </div>
                                            <h3 class="empty-state-title">Belum Ada Mutasi Transaksi</h3>
                                            <p class="empty-state-copy">
                                                Catat pemasukan awal atau pengeluaran pertama di dompet ini menggunakan tombol Catat Transaksi.
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Tab 2: Anggota --}}
            <div class="tab-panel" id="tab-members" data-tab-panel hidden>
                <div class="panel-body">
                    @if ($isOwner)
                        <form method="POST" action="{{ route('wallets.members.store', $wallet) }}" class="inline-form-card">
                            @csrf
                            <div style="font-size: 13.5px; font-weight: 700; margin-bottom: 10px;">Undang Kolaborator Baru</div>
                            <div class="inline-form-3">
                                <div>
                                    <label class="form-label" for="invite-email">Email Pengguna Terdaftar</label>
                                    <input class="form-control form-control-sm" id="invite-email" type="email" name="email" required placeholder="anggota@contoh.com">
                                </div>
                                <div>
                                    <label class="form-label" for="invite-role">Peran</label>
                                    <select class="form-control form-control-sm" id="invite-role" name="role">
                                        <option value="member" selected>Member</option>
                                        <option value="owner">Owner</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-sm btn-primary">Undang Anggota</button>
                            </div>
                        </form>
                    @endif

                    <div class="item-list">
                        @foreach ($wallet->users as $member)
                            @php $memberRole = $member->pivot->role; @endphp
                            <div class="item-row">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div class="user-avatar" style="background-color: var(--bg-subtle); color: var(--brand-primary-hover);">
                                        {{ strtoupper(mb_substr($member->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <div style="font-weight: 600; font-size: 14px;">
                                            {{ $member->name }}
                                            @if ($member->id === Auth::id())
                                                <span style="font-size: 12px; color: var(--text-muted); font-weight: 400;">(Anda)</span>
                                            @endif
                                        </div>
                                        <div style="font-size: 12.5px; color: var(--text-secondary);">{{ $member->email }}</div>
                                    </div>
                                </div>

                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span class="badge {{ $memberRole === 'owner' ? 'badge-owner' : 'badge-member' }}">
                                        {{ ucfirst($memberRole) }}
                                    </span>

                                    @if ($isOwner && !($memberRole === 'owner' && $wallet->owners()->count() <= 1))
                                        <form method="POST" action="{{ route('wallets.members.destroy', [$wallet, $member]) }}" data-confirm="Keluarkan {{ $member->name }} dari dompet ini?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-ghost" aria-label="Keluarkan {{ $member->name }}">
                                                <x-icon name="trash" class="icon-sm" />
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Tab 3: Kategori --}}
            <div class="tab-panel" id="tab-categories" data-tab-panel hidden>
                <div class="panel-body">
                    @if ($isOwner)
                        <form method="POST" action="{{ route('wallets.categories.store', $wallet) }}" class="inline-form-card">
                            @csrf
                            <div style="font-size: 13.5px; font-weight: 700; margin-bottom: 10px;">Tambah Kategori Baru</div>
                            <div class="inline-form-4">
                                <div>
                                    <label class="form-label" for="cat-name">Nama Kategori</label>
                                    <input class="form-control form-control-sm" id="cat-name" type="text" name="name" required maxlength="80" placeholder="Contoh: Internet & Listrik">
                                </div>
                                <div>
                                    <label class="form-label" for="cat-type">Tipe</label>
                                    <select class="form-control form-control-sm" id="cat-type" name="type">
                                        <option value="expense" selected>Pengeluaran</option>
                                        <option value="income">Pemasukan</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label" for="cat-icon">Ikon</label>
                                    <select class="form-control form-control-sm" id="cat-icon" name="icon">
                                        <option value="food">Makanan</option>
                                        <option value="transport">Transportasi</option>
                                        <option value="bills">Tagihan</option>
                                        <option value="shopping">Belanja</option>
                                        <option value="health">Kesehatan</option>
                                        <option value="entertainment">Hiburan</option>
                                        <option value="education">Edukasi</option>
                                        <option value="salary">Gaji</option>
                                        <option value="gift">Hadiah / Setoran</option>
                                        <option value="tag" selected>Lainnya</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-sm btn-primary">Tambah</button>
                            </div>
                        </form>
                    @endif

                    <div class="item-list">
                        @foreach ($wallet->categories as $category)
                            <div class="item-row">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span style="width: 32px; height: 32px; border-radius: 8px; background-color: var(--bg-subtle); color: var(--brand-primary-hover); display: grid; place-items: center;">
                                        <x-icon :name="$category->icon" class="icon-sm" />
                                    </span>
                                    <div>
                                        <div style="font-weight: 600; font-size: 14px;">{{ $category->name }}</div>
                                    </div>
                                </div>

                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span class="badge {{ $category->type === 'income' ? 'badge-income' : 'badge-expense' }}">
                                        {{ $category->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}
                                    </span>

                                    @if ($isOwner)
                                        <form method="POST" action="{{ route('wallets.categories.destroy', [$wallet, $category]) }}" data-confirm="Hapus kategori {{ $category->name }}? Transaksi terkait tidak akan ikut terhapus.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-ghost" aria-label="Hapus kategori {{ $category->name }}">
                                                <x-icon name="trash" class="icon-sm" />
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Tab 4: Laporan & Log Aktivitas (Khusus Owner) --}}
            @if ($isOwner)
                <div class="tab-panel" id="tab-reports" data-tab-panel hidden>
                    <div class="panel-body">
                        <h3 style="margin: 0 0 12px; font-size: 14px; font-weight: 700;">
                            Pengeluaran per Kategori ({{ $activeMonth }})
                        </h3>
                        @if ($expenseBreakdown->isEmpty())
                            <p style="font-size: 13.5px; color: var(--text-secondary); margin: 0 0 24px;">
                                Belum ada pengeluaran tercatat pada bulan {{ $activeMonth }}.
                            </p>
                        @else
                            @php
                                $maxCatTotal = max(1, $expenseBreakdown->max('total'));
                            @endphp
                            <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 24px;">
                                @foreach ($expenseBreakdown as $item)
                                    <div>
                                        <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 4px;">
                                            <span style="font-weight: 600;">{{ $item['category'] }} ({{ $item['count'] }}x)</span>
                                            <span class="tabular" style="font-weight: 700;">{{ $item['formatted'] }}</span>
                                        </div>
                                        <div class="budget-track">
                                            <div class="budget-fill" style="width: {{ round(($item['total'] / $maxCatTotal) * 100, 1) }}%;"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <h3 style="margin: 0 0 12px; font-size: 14px; font-weight: 700;">Log Aktivitas Dompet</h3>
                        <div class="item-list" data-activity-list>
                            @forelse ($activityLogs as $log)
                                <div class="item-row" style="align-items: flex-start;">
                                    <div>
                                        <div style="font-size: 13.5px; color: var(--text-primary);">{{ $log->description }}</div>
                                        <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">
                                            {{ $log->action }} &middot; {{ $log->created_at?->format('d M Y H:i') }}
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <p style="font-size: 13.5px; color: var(--text-secondary);">Belum ada aktivitas tercatat.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endif
        </section>

        {{-- Right Sidebar: Budget Limits --}}
        <aside class="surface-panel">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Batas Anggaran</h2>
                    <div style="font-size: 12px; color: var(--text-secondary);">Bulan <span class="tabular">{{ $activeMonth }}</span></div>
                </div>
                @if ($isOwner)
                    <button type="button" class="btn btn-sm btn-secondary" data-modal-open="budget-modal">
                        <x-icon name="plus" class="icon-sm" />
                        <span>Atur Limit</span>
                    </button>
                @endif
            </div>

            <div class="panel-body">
                <form method="GET" action="{{ route('wallets.show', $wallet) }}" style="display: flex; gap: 8px; margin-bottom: 16px;">
                    <input type="month" class="form-control form-control-sm tabular" name="month" value="{{ $activeMonth }}" aria-label="Pilih bulan anggaran">
                    <button type="submit" class="btn btn-sm btn-secondary">Tampilkan</button>
                </form>

                <div class="budget-list" data-budget-list data-active-month="{{ $activeMonth }}">
                    @forelse ($serializedBudgets as $limit)
                        <div class="budget-item"
                             data-budget-id="{{ $limit['id'] }}"
                             data-budget-category-id="{{ $limit['category_id'] }}"
                             data-budget-month="{{ $limit['month'] }}">
                            <div class="budget-item-head">
                                <span class="budget-cat-name">
                                    <x-icon :name="$limit['category_icon']" class="icon-sm" />
                                    <span>{{ $limit['category_name'] }}</span>
                                </span>
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <span class="badge tabular {{ $limit['status'] === 'exceeded' ? 'badge-exceeded' : ($limit['status'] === 'warning' ? 'badge-warning' : 'badge-income') }}" data-budget-badge>
                                        {{ $limit['percentage'] }}%
                                    </span>
                                    @if ($isOwner)
                                        <form method="POST" action="{{ route('wallets.budgets.destroy', [$wallet, $limit['id']]) }}" data-confirm="Hapus batas anggaran {{ $limit['category_name'] }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-ghost" style="padding: 3px;" aria-label="Hapus budget">
                                                <x-icon name="trash" class="icon-sm" />
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            <div class="budget-track">
                                <div class="budget-fill {{ $limit['status'] === 'exceeded' ? 'is-exceeded' : ($limit['status'] === 'warning' ? 'is-warning' : '') }}"
                                     data-budget-bar
                                     style="width: {{ $limit['bar_width'] }}%;"></div>
                            </div>

                            <div class="budget-figures tabular">
                                <span>Terpakai: <strong data-budget-spent>{{ $limit['spent_formatted'] }}</strong></span>
                                <span>Batas: <strong data-budget-limit>{{ $limit['limit_formatted'] }}</strong></span>
                            </div>
                        </div>
                    @empty
                        <div style="text-align: center; padding: 20px 8px; color: var(--text-secondary); font-size: 13px;">
                            Belum ada batas anggaran untuk bulan {{ $activeMonth }}.
                            @if ($isOwner)
                                Klik <strong>Atur Limit</strong> untuk membatasi pengeluaran per kategori.
                            @endif
                        </div>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
</div>

{{-- Modal Catat Transaksi (AJAX) --}}
<div class="modal-backdrop" id="transaction-modal" hidden role="dialog" aria-modal="true" aria-labelledby="tx-modal-title">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title" id="tx-modal-title">Catat Transaksi Baru</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup">
                <x-icon name="x" />
            </button>
        </div>
        <form id="transaction-form">
            <div class="modal-body">
                <div class="alert alert-error" id="tx-form-error" hidden role="alert">
                    <x-icon name="alert" />
                    <span id="tx-form-error-text"></span>
                </div>

                <div class="form-group">
                    <span class="form-label">Tipe Transaksi</span>
                    <div class="type-toggle">
                        <div class="type-radio">
                            <input type="radio" id="tx-type-expense" name="type" value="expense" checked>
                            <label for="tx-type-expense">
                                <x-icon name="arrow-up" class="icon-sm" />
                                <span>Pengeluaran</span>
                            </label>
                        </div>
                        <div class="type-radio">
                            <input type="radio" id="tx-type-income" name="type" value="income">
                            <label for="tx-type-income">
                                <x-icon name="arrow-down" class="icon-sm" />
                                <span>Pemasukan</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label class="form-label" for="tx-category">Kategori</label>
                        <select class="form-control" id="tx-category" name="category_id" required></select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="tx-date">Tanggal Transaksi</label>
                        <input class="form-control tabular" id="tx-date" type="date" name="transaction_date" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="tx-amount">Nominal ({{ $wallet->currency }})</label>
                    <input class="form-control tabular" id="tx-amount" type="number" step="0.01" min="0.01" name="amount" required placeholder="0">
                </div>

                <div class="form-group">
                    <label class="form-label" for="tx-title">Judul Transaksi</label>
                    <input class="form-control" id="tx-title" type="text" name="title" required maxlength="160" placeholder="Contoh: Makan Siang Tim">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="tx-notes">Catatan (Opsional)</label>
                    <textarea class="form-control" id="tx-notes" name="notes" rows="2" maxlength="1000" placeholder="Keterangan tambahan..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary" id="tx-submit-btn">Simpan Transaksi</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Transfer Antar-Dompet (Owner) --}}
@if ($isOwner && $transferDestinations->isNotEmpty())
<div class="modal-backdrop" id="transfer-modal" hidden role="dialog" aria-modal="true" aria-labelledby="transfer-modal-title">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title" id="transfer-modal-title">Transfer dari {{ $wallet->name }}</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup">
                <x-icon name="x" />
            </button>
        </div>
        <form id="transfer-form" data-transfer-form data-transfer-url="{{ route('wallets.transfer') }}" data-active-wallet-id="{{ $wallet->id }}">
            <input type="hidden" name="from_wallet_id" value="{{ $wallet->id }}">
            <div class="modal-body">
                <div class="alert alert-error" data-transfer-error hidden role="alert">
                    <x-icon name="alert" />
                    <span data-transfer-error-text></span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="transfer-to-wallet">Dompet Tujuan ({{ $wallet->currency }})</label>
                    <select class="form-control" id="transfer-to-wallet" name="to_wallet_id" required>
                        @foreach ($transferDestinations as $dest)
                            <option value="{{ $dest->id }}">{{ $dest->name }} (Saldo: {{ $dest->formatAmount($dest->balance) }})</option>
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
                    <label class="form-label" for="transfer-title">Judul Transfer (Opsional)</label>
                    <input class="form-control" id="transfer-title" type="text" name="title" maxlength="160" placeholder="Contoh: Alokasi Dana Operasional">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="transfer-notes">Catatan (Opsional)</label>
                    <textarea class="form-control" id="transfer-notes" name="notes" rows="2" maxlength="1000"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary" data-transfer-submit>Kirim Transfer</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Modal Atur Budget Limit (Owner) --}}
@if ($isOwner)
<div class="modal-backdrop" id="budget-modal" hidden role="dialog" aria-modal="true" aria-labelledby="budget-modal-title">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title" id="budget-modal-title">Atur Batas Anggaran</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup">
                <x-icon name="x" />
            </button>
        </div>
        <form method="POST" action="{{ route('wallets.budgets.store', $wallet) }}">
            @csrf
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="budget-category">Kategori Pengeluaran</label>
                    <select class="form-control" id="budget-category" name="category_id" required>
                        @foreach ($wallet->categories->where('type', 'expense') as $expCat)
                            <option value="{{ $expCat->id }}">{{ $expCat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label class="form-label" for="budget-month">Bulan</label>
                        <input class="form-control tabular" id="budget-month" type="month" name="month" value="{{ $activeMonth }}" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="budget-limit-amount">Batas Anggaran ({{ $wallet->currency }})</label>
                        <input class="form-control tabular" id="budget-limit-amount" type="number" step="0.01" min="1" name="limit_amount" required placeholder="1000000">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Anggaran</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Pengaturan Dompet (Owner) --}}
<div class="modal-backdrop" id="wallet-settings-modal" hidden role="dialog" aria-modal="true" aria-labelledby="wallet-settings-title">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title" id="wallet-settings-title">Pengaturan Dompet</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup">
                <x-icon name="x" />
            </button>
        </div>
        <form method="POST" action="{{ route('wallets.update', $wallet) }}">
            @csrf
            @method('PUT')
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="edit-wallet-name">Nama Dompet</label>
                    <input class="form-control" id="edit-wallet-name" type="text" name="name" value="{{ $wallet->name }}" required maxlength="120">
                </div>

                <div class="form-group">
                    <label class="form-label" for="edit-wallet-desc">Deskripsi</label>
                    <textarea class="form-control" id="edit-wallet-desc" name="description" rows="3" maxlength="500">{{ $wallet->description }}</textarea>
                </div>

                <div style="padding-top: 14px; border-top: 1px solid var(--border-hairline); display: flex; align-items: center; justify-content: space-between;">
                    <span style="font-size: 13px; color: var(--text-secondary);">Hapus dompet ini secara permanen?</span>
                    <button type="submit" form="delete-wallet-form" class="btn btn-sm btn-danger">Hapus Dompet</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Tutup</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
        <form id="delete-wallet-form" method="POST" action="{{ route('wallets.destroy', $wallet) }}" data-confirm="Dompet &quot;{{ $wallet->name }}&quot; beserta seluruh mutasi dan anggarannya akan dihapus permanen. Lanjutkan?">
            @csrf
            @method('DELETE')
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
    <script defer src="{{ asset('js/wallet-detail.js') }}"></script>
    <script defer src="{{ asset('js/wallet-transfer.js') }}"></script>
@endpush

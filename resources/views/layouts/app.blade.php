<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'S2Flow — Collaborative Wallet & Budget Tracker')</title>
    <link rel="stylesheet" href="{{ asset('css/s2flow.css') }}">
</head>
<body>
@auth
@php
    $navWallets = Auth::user()->wallets()->orderBy('wallets.name')->get();
@endphp
<div class="app-shell">
    <header class="mobile-topbar">
        <a href="{{ route('wallets.index') }}" class="brand-name">S2Flow</a>
        <button type="button" class="btn btn-sm btn-secondary" data-rail-toggle aria-label="Buka navigasi">
            <x-icon name="menu" class="icon-sm" />
        </button>
    </header>

    <aside class="app-rail" id="app-rail" aria-label="Navigasi utama">
        <div>
            <a href="{{ route('wallets.index') }}" class="brand-lockup">
                <span class="brand-mark">S2</span>
                <span>
                    <span class="brand-name">S2Flow</span>
                    <span class="brand-sub">Collaborative Wallet</span>
                </span>
            </a>

            <div class="rail-nav-label">Workspace</div>
            <a href="{{ route('wallets.index') }}" class="rail-link {{ request()->routeIs('wallets.index') ? 'is-active' : '' }}">
                <span class="rail-link-inner">
                    <x-icon name="wallet" class="icon-sm" />
                    <span class="rail-link-text">Semua Dompet</span>
                </span>
            </a>

            <div class="rail-nav-label">Dompet Anda ({{ $navWallets->count() }})</div>
            @forelse($navWallets as $navWallet)
                <a href="{{ route('wallets.show', $navWallet) }}"
                   class="rail-link {{ request()->route('wallet')?->id === $navWallet->id ? 'is-active' : '' }}">
                    <span class="rail-link-inner">
                        <x-icon name="tag" class="icon-sm" />
                        <span class="rail-link-text">{{ $navWallet->name }}</span>
                    </span>
                    <span class="rail-role-pill">{{ $navWallet->pivot->role }}</span>
                </a>
            @empty
                <div style="padding: 8px 12px; font-size: 12px; color: var(--text-rail-muted);">
                    Belum ada dompet.
                </div>
            @endforelse
        </div>

        <div class="rail-footer">
            <div class="rail-user">
                <div class="user-avatar">
                    {{ strtoupper(mb_substr(Auth::user()->name, 0, 2)) }}
                </div>
                <div style="min-width: 0;">
                    <div class="rail-user-name">{{ Auth::user()->name }}</div>
                    <div class="rail-user-email">{{ Auth::user()->email }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-rail-logout">
                    <x-icon name="logout" class="icon-sm" />
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <main class="app-main">
        <div class="app-container">
            @if (session('status'))
                <div class="alert alert-success" role="status">
                    <x-icon name="check" />
                    <div>{{ session('status') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    <x-icon name="alert" />
                    <div>
                        <strong>Terjadi kesalahan input:</strong>
                        <ul style="margin: 4px 0 0 18px; padding: 0;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</div>
@else
    @yield('content')
@endauth

<div class="toast-stack" id="toast-stack" aria-live="polite" aria-atomic="true"></div>

@auth
    <div class="modal-backdrop" id="confirm-dialog-modal" hidden role="dialog" aria-modal="true" aria-labelledby="confirm-dialog-title">
        <div class="modal-dialog" style="max-width: 420px;">
            <div class="modal-header">
                <h2 class="modal-title" id="confirm-dialog-title">Konfirmasi Tindakan</h2>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup">
                    <x-icon name="x" />
                </button>
            </div>
            <div class="modal-body">
                <p id="confirm-dialog-message" style="margin: 0; color: var(--text-secondary);">
                    Apakah Anda yakin ingin melanjutkan?
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="button" class="btn btn-danger" id="confirm-dialog-proceed">Ya, Lanjutkan</button>
            </div>
        </div>
    </div>
@endauth

<script defer src="{{ asset('js/app-shell.js') }}"></script>
@stack('scripts')
</body>
</html>

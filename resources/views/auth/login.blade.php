@extends('layouts.app')

@section('title', 'Masuk — S2Flow')

@section('content')
<div class="auth-page">
    <section class="auth-showcase">
        <div>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 40px;">
                <span class="brand-mark">S2</span>
                <span class="brand-name" style="font-size: 20px;">S2Flow</span>
            </div>
            <h1 class="auth-showcase-title">Kelola Dompet Bersama dan Anggaran secara Real-Time.</h1>
            <p class="auth-showcase-copy">
                Catat arus kas tim atau keluarga, atur hak akses Owner dan Member, pantau batas anggaran otomatis, dan pindahkan dana antar-dompet dalam satu transaksi atomik.
            </p>
            <ul class="auth-feature-list">
                <li>
                    <span class="auth-feature-dot"><x-icon name="check" class="icon-sm" /></span>
                    <span>Transaksi instan tanpa reload halaman via Fetch API</span>
                </li>
                <li>
                    <span class="auth-feature-dot"><x-icon name="check" class="icon-sm" /></span>
                    <span>Peringatan anggaran otomatis saat pemakaian mencapai 80%</span>
                </li>
                <li>
                    <span class="auth-feature-dot"><x-icon name="check" class="icon-sm" /></span>
                    <span>Transfer antar-dompet atomik dengan jejak audit lengkap</span>
                </li>
            </ul>
        </div>
        <div style="font-size: 12.5px; color: var(--text-rail-muted);">
            S2Flow — Collaborative Wallet &amp; Budget Tracker
        </div>
    </section>

    <section class="auth-form-pane">
        <div class="auth-card">
            <h2 class="auth-card-title">Masuk ke S2Flow</h2>
            <p class="auth-card-sub">Gunakan akun terdaftar Anda untuk mengakses dompet kolaboratif.</p>

            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    <x-icon name="alert" />
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="email">Alamat Email</label>
                    <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@contoh.com">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Kata Sandi</label>
                    <input class="form-control" id="password" type="password" name="password" required placeholder="Masukkan kata sandi">
                </div>

                <div class="form-group" style="display: flex; align-items: center; justify-content: space-between;">
                    <label style="display: inline-flex; align-items: center; gap: 7px; font-size: 13px; color: var(--text-secondary); cursor: pointer;">
                        <input type="checkbox" name="remember" value="1">
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Masuk ke Workspace</button>
            </form>

            <p style="margin: 18px 0 0; font-size: 13px; color: var(--text-secondary); text-align: center;">
                Belum punya akun?
                <a href="{{ route('register') }}" style="color: var(--brand-primary-hover); font-weight: 600;">Daftar sekarang</a>
            </p>

            <div class="demo-box">
                <strong style="color: var(--text-primary);">Akun Demo (Seeder):</strong><br>
                Owner: <code>owner@s2flow.test</code> / <code>password</code><br>
                Member: <code>member@s2flow.test</code> / <code>password</code>
            </div>
        </div>
    </section>
</div>
@endsection

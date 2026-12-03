@extends('layouts.app')

@section('title', 'Daftar Akun — S2Flow')

@section('content')
<div class="auth-page">
    <section class="auth-showcase">
        <div>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 40px;">
                <span class="brand-mark">S2</span>
                <span class="brand-name" style="font-size: 20px;">S2Flow</span>
            </div>
            <h1 class="auth-showcase-title">Mulai Kolaborasi Finansial dengan Kontrol Penuh.</h1>
            <p class="auth-showcase-copy">
                Buat dompet pertama Anda dalam hitungan detik, undang anggota lewat email, dan pantau setiap rupiah masuk maupun keluar secara transparan.
            </p>
        </div>
        <div style="font-size: 12.5px; color: var(--text-rail-muted);">
            Laravel 11 &middot; Service Layer Architecture
        </div>
    </section>

    <section class="auth-form-pane">
        <div class="auth-card">
            <h2 class="auth-card-title">Buat Akun S2Flow</h2>
            <p class="auth-card-sub">Isi data berikut untuk mendaftar sebagai pengguna baru.</p>

            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    <x-icon name="alert" />
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="name">Nama Lengkap</label>
                    <input class="form-control" id="name" type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="Contoh: Raka Pratama">
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Alamat Email</label>
                    <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" required placeholder="raka@contoh.com">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Kata Sandi</label>
                    <input class="form-control" id="password" type="password" name="password" required placeholder="Minimal 8 karakter">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password_confirmation">Konfirmasi Kata Sandi</label>
                    <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" required placeholder="Ulangi kata sandi">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Daftar &amp; Masuk</button>
            </form>

            <p style="margin: 18px 0 0; font-size: 13px; color: var(--text-secondary); text-align: center;">
                Sudah memiliki akun?
                <a href="{{ route('login') }}" style="color: var(--brand-primary-hover); font-weight: 600;">Masuk di sini</a>
            </p>
        </div>
    </section>
</div>
@endsection

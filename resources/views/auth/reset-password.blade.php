<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#0f766e"><title>Kata sandi baru · Presensi {{ $institution->name }}</title><link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml"><link rel="stylesheet" href="{{ asset('css/app.css') }}"><link rel="stylesheet" href="{{ asset('css/login-demo.css') }}?v=20260813-3"></head>
<body class="auth-simple-page">
<main class="auth-simple-card">
    <a class="institution-brand" href="{{ route('login') }}"><span class="institution-logo-shell">@if($institution->logo_path)<img src="{{ asset('storage/'.$institution->logo_path) }}" alt="Logo {{ $institution->name }}">@else<span class="institution-logo-initial">{{ strtoupper(substr($institution->name, 0, 1)) }}</span>@endif</span><span class="institution-brand-copy"><strong>Presensi Pegawai</strong><small>{{ $institution->name }}</small></span></a>
    <span class="auth-simple-icon">✓</span><span class="eyebrow">KEAMANAN AKUN</span>
    <h1>Buat kata sandi baru</h1><p>Gunakan minimal delapan karakter yang mengandung huruf dan angka.</p>
    <form method="post" action="{{ route('password.update') }}">@csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label>Alamat email<div class="login-input"><i>@</i><input type="email" name="email" value="{{ old('email', $email) }}" required></div>@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
        <label>Kata sandi baru<div class="login-input"><i>●</i><input id="reset-password" type="password" name="password" required><button class="password-toggle" type="button" data-password-toggle="reset-password" aria-label="Tampilkan kata sandi">◉</button></div>@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
        <label>Konfirmasi kata sandi<div class="login-input"><i>●</i><input id="reset-confirmation" type="password" name="password_confirmation" required><button class="password-toggle" type="button" data-password-toggle="reset-confirmation" aria-label="Tampilkan kata sandi">◉</button></div></label>
        <button class="btn primary full" type="submit">Simpan kata sandi baru</button>
    </form>
    <a class="auth-back-link" href="{{ route('login') }}">← Kembali ke halaman login</a>
</main>
<script src="{{ asset('js/auth-ui.js') }}?v=20260727-1"></script>
</body></html>

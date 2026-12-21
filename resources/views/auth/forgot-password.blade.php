<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#0f766e"><title>Lupa kata sandi · Presensi {{ $institution->name }}</title><link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml"><link rel="stylesheet" href="{{ asset('css/app.css') }}"><link rel="stylesheet" href="{{ asset('css/login-demo.css') }}?v=20260813-3"></head>
<body class="auth-simple-page">
<main class="auth-simple-card">
    <a class="institution-brand" href="{{ route('login') }}"><span class="institution-logo-shell">@if($institution->logo_path)<img src="{{ asset('storage/'.$institution->logo_path) }}" alt="Logo {{ $institution->name }}">@else<span class="institution-logo-initial">{{ strtoupper(substr($institution->name, 0, 1)) }}</span>@endif</span><span class="institution-brand-copy"><strong>Presensi Pegawai</strong><small>{{ $institution->name }}</small></span></a>
    <span class="auth-simple-icon">↻</span><span class="eyebrow">PEMULIHAN AKUN</span>
    <h1>Lupa kata sandi?</h1><p>Masukkan email yang terdaftar. Kami akan mengirimkan tautan aman untuk membuat kata sandi baru.</p>
    @if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
    <form method="post" action="{{ route('password.email') }}">@csrf
        <label>Alamat email<div class="login-input"><i>@</i><input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@instansi.id"></div>@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
        <button class="btn primary full" type="submit">Kirim tautan pemulihan</button>
    </form>
    <a class="auth-back-link" href="{{ route('login') }}">← Kembali ke halaman login</a>
</main>
</body></html>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#076b80">
    <title>Masuk · Presensi {{ $institution->name }}</title><link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}"><link rel="stylesheet" href="{{ asset('css/login-demo.css') }}?v=20260813-3">
    <link rel="stylesheet" href="{{ asset('css/rsud-theme.css') }}?v=20261209-1">
    <link rel="stylesheet" href="{{ asset('css/rsud-login.css') }}?v=20261228-2">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/pwa-192.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <script src="{{ asset('js/pwa-install.js') }}?v=20261228-1" defer></script>
</head>
<body class="login-page rsud-login">
<section class="login-visual">
    <a class="institution-brand institution-brand-light" href="/" aria-label="{{ $institution->name }}">
        <span class="institution-logo-shell">@if($institution->logo_path)<img src="{{ asset('storage/'.$institution->logo_path) }}" alt="Logo {{ $institution->name }}">@else<img src="{{ asset('images/logo-rsud-embung-fatimah.png') }}" alt="Logo {{ $institution->name }}">@endif</span>
        <span class="institution-brand-copy"><strong>Presensi Pegawai</strong><small>{{ $institution->name }}</small></span>
    </a>
    <div class="visual-copy">
        <span class="pill">Presensi pegawai &middot; Kota Batam</span>
        <h1>Selamat datang.<br><em>Selamat bertugas.</em></h1>
        <p>{{ $institution->name }}</p>
        <small>Catat kehadiran Anda, lihat jadwal kerja, dan ajukan cuti atau izin di sini.</small>
    </div>
    <div class="rsud-login-caption">
        <span class="rsud-caption-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 21S3 16 3 9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c0 7-9 12-9 12Z"/><path d="M7 12h3l2-4 2 7 2-3h2"/></svg></span>
        <div><strong>Untuk rekan-rekan rumah sakit</strong><p>Satu tempat untuk urusan kehadiran sehari-hari.</p></div>
    </div>
</section>
<main class="login-form-wrap">
    <div class="login-card">
        <div class="login-form-brand institution-brand">
            <span class="institution-logo-shell">@if($institution->logo_path)<img src="{{ asset('storage/'.$institution->logo_path) }}" alt="Logo {{ $institution->name }}">@else<img src="{{ asset('images/logo-rsud-embung-fatimah.png') }}" alt="Logo {{ $institution->name }}">@endif</span>
            <span class="institution-brand-copy"><strong>Presensi Pegawai</strong><small>{{ $institution->name }}</small></span>
        </div>
        <span class="eyebrow">AKUN PEGAWAI</span><h2>Masuk ke presensi</h2><p>Pegawai menggunakan nomor KTP. Administrator dapat menggunakan email.</p>
        @if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
        <form method="post" action="{{ route('login.store') }}" data-loading-form>@csrf
            <label>NIK / nomor KTP atau email admin
                <div class="login-input"><i>@</i><input id="login-identity" type="text" name="login" value="{{ old('login') }}" placeholder="Masukkan NIK / nomor KTP atau email admin" required autofocus autocomplete="username"></div>
                @error('login')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label>Kata sandi
                <div class="login-input"><i>●</i><input id="login-password" type="password" name="password" placeholder="Masukkan kata sandi" required autocomplete="current-password"><button class="password-toggle" type="button" data-password-toggle="login-password" aria-label="Tampilkan kata sandi">◉</button></div>
                @error('password')<small class="field-error">{{ $message }}</small>@enderror
                <small class="caps-lock-hint" data-caps-lock hidden>Caps Lock sedang aktif</small>
            </label>
            <div class="login-options"><label class="check"><input type="checkbox" name="remember" value="1"><span>Ingat saya</span></label><a href="{{ route('password.request') }}">Lupa kata sandi?</a></div>
            <button class="btn primary full login-submit" type="submit" data-loading-text="Sedang masuk…">Masuk ke Presensi <span>→</span></button>
        </form>

        <section class="login-pwa" data-pwa-install>
            <div><strong>Presensi lebih mudah diakses</strong><p>Pasang aplikasi di layar utama perangkat Anda.</p></div>
            <button class="btn secondary full" type="button" data-pwa-button aria-describedby="pwa-install-help" aria-expanded="false">Instal Aplikasi</button>
            <p id="pwa-install-help" class="login-pwa-help" data-pwa-help role="status" hidden></p>
        </section>

        <div class="registration-choice">
@unless(config('employees.official_only'))            <a href="{{ route('employee-register') }}"><span>＋</span><div><strong>Pendaftaran pegawai</strong><small>Daftar langsung dan tunggu persetujuan administrator</small></div><b>→</b></a>@endunless
        </div>

        @if(config('app.demo_mode'))
        <details class="demo-account-disclosure"><summary>Coba akun demo <span aria-hidden="true">+</span></summary>
        <div class="demo-account">
            <div class="demo-heading"><b>Akun Demo Payroll & Presensi</b><span>Klik salah satu akun</span></div>
            <button type="button" class="demo-login" data-login="admin@demo.test"><span>Administrator</span><strong>admin@demo.test</strong><small>Klik untuk mengisi akun admin</small></button>
            <button type="button" class="demo-login" data-login="andi@demo.test"><span>Pegawai</span><strong>andi@demo.test</strong><small>Klik untuk mengisi akun pegawai</small></button>
            <div class="demo-password">Kata sandi: <code>demo12345</code></div>
        </div>
        </details>
        @endif

        <p id="bantuan-presensi" class="rsud-login-help">Kendala akses akun? Hubungi administrator presensi rumah sakit.</p><footer class="login-footer"><nav><a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a><a href="{{ route('legal.terms') }}">Ketentuan</a><a href="#bantuan-presensi">Bantuan</a></nav><small>© {{ date('Y') }} {{ $institution->name }} · Data lokasi dan foto dilindungi.</small></footer>
    </div>
</main>
<script src="{{ asset('js/auth-ui.js') }}?v=20260727-1"></script>
@if(config('app.demo_mode'))<script>document.querySelectorAll('.demo-login').forEach(function(button){button.addEventListener('click',function(){document.getElementById('login-identity').value=button.dataset.login;document.getElementById('login-password').value='demo12345';document.getElementById('login-password').focus()})});</script>@endif
</body></html>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#0f766e">
    <title>Registrasi Pegawai · {{ $institution->name }}</title><link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}"><link rel="stylesheet" href="{{ asset('css/admin.css') }}"><link rel="stylesheet" href="{{ asset('css/invitations.css') }}?v=20260814-1"><link rel="stylesheet" href="{{ asset('css/login-demo.css') }}?v=20260813-3">
</head>
<body class="register-page">
<main class="register-shell employee-registration-shell">
    <a class="institution-brand" href="{{ route('login') }}"><span class="institution-logo-shell">@if($institution->logo_path)<img src="{{ asset('storage/'.$institution->logo_path) }}" alt="Logo {{ $institution->name }}">@else<span class="institution-logo-initial">{{ strtoupper(substr($institution->name, 0, 1)) }}</span>@endif</span><span class="institution-brand-copy"><strong>Presensi Pegawai</strong><small>{{ $institution->name }}</small></span></a>
    <section class="register-card">
        <div class="employee-register-head"><span class="invitation-symbol">＋</span><div><span class="eyebrow">PENDAFTARAN PEGAWAI</span><h1>Registrasi pegawai</h1><p>Lengkapi data diri Anda. Akun akan aktif setelah disetujui administrator.</p></div></div>
        @if($errors->any())<div class="alert error"><strong>Pendaftaran belum berhasil.</strong><span>{{ $errors->first() }}</span></div>@endif
        <form method="post" action="{{ route('employee-register.store') }}" class="register-form">@csrf
            <label>Nama lengkap<input name="name" value="{{ old('name') }}" required maxlength="100" placeholder="Sesuai identitas kepegawaian"></label>
            <label>ID pegawai / NIK<input name="employee_id" value="{{ old('employee_id') }}" required maxlength="30" placeholder="Contoh: PGW-1024"></label>
            <label>Email<input type="email" name="email" value="{{ old('email') }}" required maxlength="120" placeholder="nama@instansi.id"></label>
            <label>Jabatan<input name="position" value="{{ old('position') }}" required maxlength="100" placeholder="Jabatan Anda"></label>
            <label class="span-2">Departemen / Unit kerja<input name="department" value="{{ old('department') }}" required maxlength="100" placeholder="Contoh: Teknologi Informasi"></label>
            <label>Kata sandi<input type="password" name="password" required minlength="8" autocomplete="new-password"><small>Minimal 8 karakter, berisi huruf dan angka.</small></label>
            <label>Konfirmasi kata sandi<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
            <div class="span-2 registration-notice"><span>i</span><p>Administrator akan menentukan kategori tenaga, lokasi kerja, dan shift sebelum mengaktifkan akun Anda.</p></div>
            <div class="span-2 registration-consents">
                <label><input type="checkbox" name="privacy_consent" value="1" required @checked(old('privacy_consent'))><span>Saya menyetujui <a href="{{ route('legal.privacy') }}" target="_blank">Kebijakan Privasi</a> dan pemrosesan data kepegawaian.</span></label>
                <label><input type="checkbox" name="biometric_consent" value="1" required @checked(old('biometric_consent'))><span>Saya menyetujui penggunaan foto wajah dan lokasi untuk verifikasi presensi.</span></label>
            </div>
            <div class="span-2 register-actions"><a href="{{ route('login') }}">← Kembali ke login</a><button class="btn primary" type="submit">Kirim Pendaftaran <span>→</span></button></div>
        </form>
    </section>
</main>
</body></html>

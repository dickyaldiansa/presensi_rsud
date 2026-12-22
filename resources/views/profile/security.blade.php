@extends('layouts.app')
@section('title', 'Keamanan Akun')
@section('heading', 'Keamanan akun')
@section('content')
<div class="security-page-grid">
    <section class="panel security-panel security-credentials">
        <div class="security-panel-head"><span>✎</span><div><span class="eyebrow">KREDENSIAL LOGIN</span><h3>{{ auth()->user()->pegawai_id ? 'Keamanan login dan kata sandi' : 'Ganti ID pegawai dan kata sandi' }}</h3><p>{{ auth()->user()->pegawai_id ? 'Nomor KTP mengikuti biodata. Gunakan Edit Data di menu Biodata & Berkas untuk koreksi identitas.' : 'Anda dapat mengganti salah satu atau keduanya. Konfirmasikan perubahan menggunakan kata sandi saat ini.' }}</p></div></div>
        <form method="post" action="{{ route('security.credentials.update') }}" class="credentials-form">@csrf @method('put')
            <div class="credentials-fields">
                <label>{{ auth()->user()->pegawai_id ? 'NIK / nomor KTP' : 'ID pegawai / NIK baru' }}<input name="employee_id" value="{{ old('employee_id', auth()->user()->employee_id) }}" maxlength="30" autocomplete="username" @readonly(auth()->user()->pegawai_id) required><small>{{ auth()->user()->pegawai_id ? 'Nomor KTP digunakan sebagai username.' : 'ID ini akan digunakan saat login berikutnya.' }}</small></label>
                <label>Kata sandi saat ini<input type="password" name="current_password" autocomplete="current-password" required><small>Wajib untuk mengonfirmasi perubahan.</small></label>
                <label>Kata sandi baru <em>Opsional</em><input type="password" name="password" minlength="8" autocomplete="new-password"><small>Minimal 8 karakter, mengandung huruf dan angka.</small></label>
                <label>Konfirmasi kata sandi baru<input type="password" name="password_confirmation" minlength="8" autocomplete="new-password"><small>Biarkan keduanya kosong jika hanya mengganti ID.</small></label>
            </div>
            <div class="credentials-actions"><span>{{ auth()->user()->pegawai_id ? 'Password baru berlaku pada login berikutnya.' : 'Perubahan ID berlaku pada login berikutnya.' }}</span><button class="btn primary" type="submit">Simpan Kredensial</button></div>
        </form>
    </section>
    <section class="panel security-panel">
        <div class="security-panel-head"><span>⌁</span><div><span class="eyebrow">PERLINDUNGAN LOGIN</span><h3>Verifikasi dua langkah</h3><p>Tambahkan kode keamanan yang dikirim melalui email saat administrator login.</p></div></div>
        @if(auth()->user()->is_admin)
            @if(! $mailReady)<div class="security-warning">Pengiriman email SMTP belum dikonfigurasi. Fitur dapat diaktifkan setelah pengaturan email selesai.</div>@endif
            <form method="post" action="{{ auth()->user()->two_factor_enabled ? route('security.two-factor.disable') : route('security.two-factor.enable') }}">@csrf @method('put')
                <label>Kata sandi saat ini<input type="password" name="current_password" required></label>
                <button class="btn {{ auth()->user()->two_factor_enabled ? 'secondary' : 'primary' }}" @disabled(! $mailReady && ! auth()->user()->two_factor_enabled)>{{ auth()->user()->two_factor_enabled ? 'Nonaktifkan verifikasi' : 'Aktifkan verifikasi dua langkah' }}</button>
            </form>
        @else
            <div class="security-info">Verifikasi dua langkah saat ini diprioritaskan untuk akun administrator.</div>
        @endif
    </section>
    <section class="panel security-panel">
        <div class="security-panel-head"><span>▣</span><div><span class="eyebrow">PERANGKAT AKTIF</span><h3>Sesi login Anda</h3><p>Keluar dari browser atau perangkat yang sudah tidak digunakan.</p></div></div>
        <div class="session-list">
            @foreach($sessions as $session)
            <article><span>{{ str_contains(strtolower($session->user_agent ?? ''), 'mobile') ? '▯' : '▰' }}</span><div><strong>{{ str_contains(strtolower($session->user_agent ?? ''), 'mobile') ? 'Perangkat seluler' : 'Browser desktop' }} @if($session->id === $currentSessionId)<b>Saat ini</b>@endif</strong><small>IP {{ $session->ip_address ?: 'tidak diketahui' }} · aktif {{ \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans() }}</small></div>@if($session->id !== $currentSessionId)<form method="post" action="{{ route('security.sessions.destroy', $session->id) }}">@csrf @method('delete')<button>Keluarkan</button></form>@endif</article>
            @endforeach
        </div>
    </section>
</div>
@endsection

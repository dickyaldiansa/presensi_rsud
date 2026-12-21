@extends('layouts.app')
@section('title', 'Ringkasan')
@section('heading', 'Halo, '.$user->name.'!')
@section('content')
<section class="hero-grid">
    <article class="welcome-card">
        <div><span class="pill">{{ strtoupper($user->department ?? 'PEGAWAI') }}</span><h2>Siap untuk hari yang produktif?</h2><p>@if(!$canAttend)Pengaturan presensi Anda belum lengkap. Periksa rinciannya sebelum mencatat kehadiran.@else Pilih shift sesuai jadwal Anda sebelum melakukan presensi.@endif</p><a class="btn light" href="{{ route('attendance.create') }}">◎ {{ (!$canAttend) ? 'Periksa pengaturan presensi' : (!$today ? 'Presensi Masuk' : (!$today->check_out_at ? 'Presensi Pulang' : 'Presensi Selesai')) }}</a></div>
        <div class="clock"><strong id="live-time">{{ now()->format('H:i') }}</strong><span>WIB · {{ now()->translatedFormat('d M Y') }}</span></div>
    </article>
    <article class="today-card">
        <div class="card-title"><div><span class="eyebrow">STATUS HARI INI</span><h3>{{ $today ? ($today->check_out_at ? 'Presensi lengkap' : 'Sudah presensi masuk') : 'Belum presensi' }}</h3></div><span class="status-dot {{ $today ? 'online' : '' }}"></span></div>
        <div class="timeline-row"><div><i>→</i><span>Jam masuk</span><strong>{{ $today?->check_in_at?->format('H:i') ?? '--:--' }}</strong></div><div><i>←</i><span>Jam pulang</span><strong>{{ $today?->check_out_at?->format('H:i') ?? '--:--' }}</strong></div></div>
        <div class="location-line">⌖ <span>{{ $user->office?->name ?? 'Kantor belum diatur' }}</span><b>@if($today?->shift){{ $today->shift->name }} · {{ substr($today->shift->start_time,0,5) }}–{{ substr($today->shift->end_time,0,5) }}@else—@endif</b></div>
    </article>
</section>
<section class="stats-grid">
    <article><span class="stat-icon green">✓</span><div><span>Hadir bulan ini</span><strong>{{ $presentCount }} <small>hari</small></strong></div></article>
    <article><span class="stat-icon amber">◷</span><div><span>Terlambat bulan ini</span><strong>{{ $lateMinutes }} <small>menit · {{ $lateCount }} kali</small></strong></div></article>
    <article><span class="stat-icon red">!</span><div><span>Konversi absen</span><strong>{{ $absenceDays }} <small>hari · sisa {{ $remainingLateMinutes }}/450 menit</small></strong></div></article>
    <article><span class="stat-icon blue">◴</span><div><span>Shift kerja</span><strong>{{ $today?->shift?->name ?? 'Pilih saat presensi' }} @if($today?->shift)<small>{{ substr($today->shift->start_time,0,5) }}–{{ substr($today->shift->end_time,0,5) }}</small>@endif</strong></div></article>
</section>
@if($institution->verify_face)
@if($user->pendingFacePhotoRequest)
<a class="profile-reminder" href="{{ route('profile.edit') }}"><span class="profile-reminder-icon">◷</span><div><strong>Foto wajah menunggu validasi</strong><p>Presensi dapat digunakan setelah administrator menyetujui foto Anda.</p></div><b>Lihat status →</b></a>
@elseif(!$user->avatar || !$user->profile_photo_verified_at)
<a class="profile-reminder" href="{{ route('profile.edit') }}"><span class="profile-reminder-icon">◉</span><div><strong>Ajukan foto wajah Anda</strong><p>Ambil foto melalui kamera untuk diperiksa administrator.</p></div><b>Ajukan sekarang →</b></a>
@endif
@endif
<section class="panel">
    <div class="panel-head"><div><span class="eyebrow">AKTIVITAS TERBARU</span><h3>Riwayat presensi</h3></div><a href="{{ route('attendance.history') }}">Lihat semua →</a></div>
    <div class="attendance-list">
        @forelse($recent as $item)<div class="attendance-row"><div class="date-box"><strong>{{ $item->attendance_date->format('d') }}</strong><span>{{ strtoupper($item->attendance_date->translatedFormat('M')) }}</span></div><div class="attendance-day"><strong>{{ $item->attendance_date->translatedFormat('l') }}</strong><span>{{ $item->office->name ?? 'Kantor' }}</span></div><div class="attendance-time"><span>Masuk<strong>{{ $item->check_in_at->format('H:i') }}</strong></span><i>→</i><span>Pulang<strong>{{ $item->check_out_at?->format('H:i') ?? '--:--' }}</strong></span></div><span class="badge {{ $item->status }}">{{ $item->status === 'late' ? 'Terlambat' : 'Tepat waktu' }}</span></div>
        @empty <div class="empty-state">Belum ada riwayat presensi. Mulai dengan presensi hari ini.</div>@endforelse
    </div>
</section>
@endsection
@push('scripts')<script>setInterval(()=>{const n=new Date();document.getElementById('live-time').textContent=n.toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit',hour12:false})},1000)</script>@endpush

@extends('layouts.app')
@section('title', 'Dashboard Administrator')
@section('heading', 'Kehadiran pegawai')
@section('content')
<div class="admin-welcome"><div><span class="pill">REKAP HARIAN</span><h2>Ringkasan kehadiran hari ini</h2><p>Data presensi masuk dan pulang pegawai, cuti, serta izin pada hari ini.</p></div><div class="admin-date"><strong>{{ now()->format('H:i') }}</strong><span>{{ now()->translatedFormat('d F Y') }}</span></div></div>
<section class="notification-strip lkh-notifications"><a href="{{ route('admin.employees.index') }}"><i><svg aria-hidden="true"><use href="#i-camera"/></svg></i><div><span>Foto wajah menunggu</span><strong>{{ $pendingFacePhotos }} pengajuan</strong></div></a><a href="{{ route('admin.leave-requests.index',['type'=>'leave','status'=>'pending']) }}"><i><svg aria-hidden="true"><use href="#i-calendar"/></svg></i><div><span>Pengajuan cuti</span><strong>{{ $pendingLeaveOnly }} menunggu</strong></div></a><a href="{{ route('admin.leave-requests.index',['type'=>'permission','status'=>'pending']) }}"><i><svg aria-hidden="true"><use href="#i-history"/></svg></i><div><span>Surat izin</span><strong>{{ $pendingPermissionOnly }} menunggu</strong></div></a><a href="{{ route('admin.lkh.index', ['status' => 'pending']) }}"><i><svg aria-hidden="true"><use href="#i-document"/></svg></i><div><span>Persetujuan LKH</span><strong>{{ $pendingLkhReports }} menunggu</strong></div></a></section>
<p><a class="btn secondary" href="{{ route('admin.attendance-corrections.index', ['status' => 'pending']) }}">Periksa pengajuan koreksi presensi &rarr;</a></p>
<section class="admin-stat-grid">
    <article><i class="green"><svg aria-hidden="true"><use href="#i-users"/></svg></i><div><span>Total pegawai</span><strong>{{ $totalEmployees }}</strong><small>pegawai terdaftar</small></div></article>
    <article><i class="blue"><svg aria-hidden="true"><use href="#i-user"/></svg></i><div><span>Hadir hari ini</span><strong>{{ $presentToday }}</strong><small>sudah presensi</small></div></article>
    <article><i class="amber"><svg aria-hidden="true"><use href="#i-clock"/></svg></i><div><span>Terlambat</span><strong>{{ $lateToday }}</strong><small>pegawai</small></div></article>
    <article><i class="red"><svg aria-hidden="true"><use href="#i-history"/></svg></i><div><span>Belum hadir</span><strong>{{ $absentToday }}</strong><small>pegawai</small></div></article>
    <article><i class="blue"><svg aria-hidden="true"><use href="#i-calendar"/></svg></i><div><span>Cuti/izin hari ini</span><strong>{{ $approvedLeaveToday }}</strong><small>{{ $pendingLeaveRequests }} menunggu persetujuan</small></div></article>
    <article><i class="red"><svg aria-hidden="true"><use href="#i-chart"/></svg></i><div><span>Konversi absen bulan ini</span><strong>{{ $absenceDaysThisMonth }}</strong><small>{{ $lateMinutesThisMonth }} menit terlambat</small></div></article>
</section>
<section class="admin-chart-grid">
    <article class="panel chart-panel">
        <div class="panel-head"><div><span class="eyebrow">7 HARI TERAKHIR</span><h3>Tren kehadiran</h3></div><div class="chart-legend"><span><i class="present"></i>Tepat waktu</span><span><i class="late"></i>Terlambat</span></div></div>
        @if($days->sum('present') + $days->sum('late') === 0)
        <div class="chart-empty-state"><svg aria-hidden="true"><use href="#i-chart"/></svg><strong>Belum ada presensi dalam 7 hari terakhir</strong><p>Grafik akan terisi setelah pegawai mencatat kehadiran.</p><a href="{{ route('admin.reports.attendance') }}">Lihat laporan presensi <span aria-hidden="true">&rarr;</span></a></div>
        @else
        <div class="bar-chart">
            @foreach($days as $day)<div class="bar-column"><div class="bars" title="{{ $day['date'] }}: {{ $day['present'] }} tepat waktu, {{ $day['late'] }} terlambat"><span class="bar present" style="height:{{ $day['present'] ? max(3,($day['present']/$maxChart)*100) : 0 }}%"></span><span class="bar late" style="height:{{ $day['late'] ? max(3,($day['late']/$maxChart)*100) : 0 }}%"></span></div><strong>{{ $day['label'] }}</strong><small>{{ $day['date'] }}</small></div>@endforeach
        </div>
        @endif
    </article>
    <article class="panel department-panel">
        <div class="panel-head"><div><span class="eyebrow">KOMPOSISI</span><h3>Pegawai per unit</h3></div></div>
        <div class="department-list">@forelse($departments as $department)<div><span>{{ filled($department->department) && $department->department !== '-' ? $department->department : 'Unit belum diisi' }}</span><strong>{{ $department->total }}</strong><i><b style="width:{{ $totalEmployees ? ($department->total/$totalEmployees)*100 : 0 }}%"></b></i></div>@empty<p class="empty-state">Data unit belum tersedia.</p>@endforelse</div>
    </article>
</section>
<section class="panel">
    <div class="panel-head"><div><span class="eyebrow">PRESENSI TERBARU</span><h3>Aktivitas pegawai</h3></div><a href="{{ route('admin.reports.attendance') }}">Buka laporan →</a></div>
    <div class="admin-activity">@forelse($recent as $item)<div><span class="employee-mini-avatar">@if($item->user->avatar)<img src="{{ asset('storage/'.$item->user->avatar) }}" alt="">@else{{ strtoupper(substr($item->user->name,0,1)) }}@endif</span><p><strong>{{ $item->user->name }}</strong><small>{{ $item->user->department }}</small></p><time>{{ $item->check_in_at->format('H:i') }}</time><span class="badge {{ $item->status }}">{{ $item->status==='late'?'Terlambat':'Tepat waktu' }}</span></div>@empty<div class="empty-state">Belum ada aktivitas presensi.</div>@endforelse</div>
</section>
@endsection

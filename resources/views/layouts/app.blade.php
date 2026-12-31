<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#076b80">
    <title>@yield('title', 'Dashboard') · Presensi {{ $institution->name }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=20260813-2">
    <script>try{if(localStorage.getItem('sidebar-collapsed')==='true')document.documentElement.classList.add('sidebar-collapsed')}catch(e){}</script>
    <link rel="stylesheet" href="{{ asset('css/face.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/shift-settings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/shift-crud.css') }}">
    <link rel="stylesheet" href="{{ asset('css/hospital-categories.css') }}">
    <link rel="stylesheet" href="{{ asset('css/face-approval.css') }}">
    <link rel="stylesheet" href="{{ asset('css/http-camera.css') }}">
    <link rel="stylesheet" href="{{ asset('css/device-test.css') }}">
    <link rel="stylesheet" href="{{ asset('css/leave-requests.css') }}?v=20261229-1">
    <link rel="stylesheet" href="{{ asset('css/office-settings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/office-settings-extra.css') }}">
    <link rel="stylesheet" href="{{ asset('css/nav-grid.css') }}?v=20260727-2">
    <link rel="stylesheet" href="{{ asset('css/messages.css') }}">
    <link rel="stylesheet" href="{{ asset('css/company-settings.css') }}?v=20261209-1">
    <link rel="stylesheet" href="{{ asset('css/profile-security.css') }}?v=20260814-1">
    <link rel="stylesheet" href="{{ asset('css/invitations.css') }}?v=20260814-1">
    <link rel="stylesheet" href="{{ asset('css/payroll.css') }}?v=20260813-1">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20260813-2">
    <link rel="stylesheet" href="{{ asset('css/rsud-theme.css') }}?v=20261209-1">
    <link rel="stylesheet" href="{{ asset('css/rsud-workspace.css') }}?v=20261209-6">
    <link rel="stylesheet" href="{{ asset('css/monthly-attendance.css') }}?v=20261209-1">
    <link rel="stylesheet" href="{{ asset('css/lkh.css') }}?v=20261222-1">
    <link rel="stylesheet" href="{{ asset('css/biodata.css') }}?v=20261231-1">
    <link rel="stylesheet" href="{{ asset('css/shift-mappings.css') }}?v=20261231-2">
    <link rel="stylesheet" href="{{ asset('css/employee-status.css') }}?v=20261231-1">
</head>
<body class="rsud-app">
<div class="app-shell">
    <aside class="sidebar {{ auth()->user()->is_admin ? 'sidebar-admin' : 'sidebar-employee' }}">
        <svg class="sidebar-icon-defs" aria-hidden="true"><defs>
            <symbol id="i-document" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 12h8M8 16h8"/></symbol>
            <symbol id="i-home" viewBox="0 0 24 24"><path d="m3 11 9-8 9 8"/><path d="M5 10v10h14V10M9 20v-6h6v6"/></symbol>
            <symbol id="i-chart" viewBox="0 0 24 24"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></symbol>
            <symbol id="i-users" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></symbol>
            <symbol id="i-user-plus" viewBox="0 0 24 24"><path d="M15 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M8 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M19 8v6M16 11h6"/></symbol>
            <symbol id="i-wallet" viewBox="0 0 24 24"><path d="M20 7V5a2 2 0 0 0-2-2H5a3 3 0 0 0 0 6h16v12H5a3 3 0 0 1-3-3V6"/><path d="M16 15h2"/></symbol>
            <symbol id="i-calendar" viewBox="0 0 24 24"><path d="M3 5h18v16H3zM16 3v4M8 3v4M3 11h18"/></symbol>
            <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
            <symbol id="i-map" viewBox="0 0 24 24"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></symbol>
            <symbol id="i-mail" viewBox="0 0 24 24"><path d="M3 5h18v14H3zM3 6l9 7 9-7"/></symbol>
            <symbol id="i-building" viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1M14 9h1M9 13h1M14 13h1M10 21v-4h4v4"/></symbol>
            <symbol id="i-history" viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></symbol>
            <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></symbol>
            <symbol id="i-camera" viewBox="0 0 24 24"><path d="M4 7h3l2-3h6l2 3h3v13H4z"/><circle cx="12" cy="13" r="4"/></symbol>
            <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></symbol>
            <symbol id="i-logout" viewBox="0 0 24 24"><path d="M10 4H4v16h6M14 8l4 4-4 4M8 12h10"/></symbol>
            <symbol id="i-panel" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M15 9l-3 3 3 3"/></symbol>
        </defs></svg>
        <div class="sidebar-head">
            <a class="brand" href="{{ auth()->user()->is_admin ? route('admin.dashboard') : route('dashboard') }}"><span class="brand-mark company-brand-mark">@if($institution->logo_path)<img src="{{ asset('storage/'.$institution->logo_path) }}" alt="Logo {{ $institution->name }}">@else<img src="{{ asset('images/logo-rsud-embung-fatimah.png') }}" alt="Logo {{ $institution->name }}">@endif</span><span class="brand-copy">Presensi pegawai<small>{{ $institution->name }}</small></span></a>
            <button class="sidebar-toggle" type="button" aria-label="Ciutkan sidebar" aria-expanded="true" title="Ciutkan sidebar"><svg><use href="#i-panel"/></svg></button>
        </div>
        <nav class="nav" aria-label="Navigasi utama">
            @if(auth()->user()->is_admin)
            <div class="nav-group"><span class="nav-group-title">Utama</span>
                <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" data-label="Dashboard" href="{{ route('admin.dashboard') }}"><svg><use href="#i-home"/></svg><span>Dashboard</span></a>
                <a class="{{ request()->routeIs('admin.reports.attendance*') ? 'active' : '' }}" data-label="Laporan Presensi" href="{{ route('admin.reports.attendance') }}"><svg><use href="#i-chart"/></svg><span>Laporan Presensi</span></a>
                <a class="{{ request()->routeIs('admin.reports.monthly.*') ? 'active' : '' }}" data-label="Rekap Bulanan" href="{{ route('admin.reports.monthly.index') }}"><svg><use href="#i-calendar"/></svg><span>Rekap Bulanan</span></a>
                <a class="{{ request()->routeIs('admin.attendance-corrections.*') ? 'active' : '' }}" data-label="Koreksi Presensi" href="{{ route('admin.attendance-corrections.index', ['status' => 'pending']) }}"><svg><use href="#i-history"/></svg><span>Koreksi Presensi</span>@if($pendingCorrectionCount)<b class="nav-count">{{ $pendingCorrectionCount }}</b>@endif</a>
            </div>
            <div class="nav-group"><span class="nav-group-title">Kepegawaian</span>
                <a class="{{ request()->routeIs('admin.employees.*') ? 'active' : '' }}" data-label="Data Pegawai" href="{{ route('admin.employees.index') }}"><svg><use href="#i-users"/></svg><span>Data Pegawai</span>@if($pendingFaceCount)<b class="nav-count">{{ $pendingFaceCount }}</b>@endif</a>
                <a class="{{ request()->routeIs('admin.registrations.*') ? 'active' : '' }}" data-label="Pendaftaran Pegawai" href="{{ route('admin.registrations.index') }}"><svg><use href="#i-user-plus"/></svg><span>Pendaftaran Pegawai</span>@if($pendingRegistrationCount)<b class="nav-count">{{ $pendingRegistrationCount }}</b>@endif</a>
                <a class="{{ request()->routeIs('admin.payroll.*') ? 'active' : '' }}" data-label="Payroll" href="{{ route('admin.payroll.index') }}"><svg><use href="#i-wallet"/></svg><span>Payroll</span></a>
                <a class="{{ request()->routeIs('admin.leave-requests.*') ? 'active' : '' }}" data-label="Cuti & Izin" href="{{ route('admin.leave-requests.index') }}"><svg><use href="#i-calendar"/></svg><span>Cuti & Izin</span>@if($pendingLeaveCount+$pendingPermissionCount)<b class="nav-count">{{ $pendingLeaveCount+$pendingPermissionCount }}</b>@endif</a>
                <a class="{{ request()->routeIs('admin.lkh.*') ? 'active' : '' }}" data-label="Persetujuan LKH" href="{{ route('admin.lkh.index') }}"><svg><use href="#i-document"/></svg><span>Persetujuan LKH</span>@if($pendingLkhCount)<b class="nav-count">{{ $pendingLkhCount }}</b>@endif</a>
                <a class="{{ request()->routeIs('admin.shifts.*') ? 'active' : '' }}" data-label="Pengaturan Shift" href="{{ route('admin.shifts.index') }}"><svg><use href="#i-clock"/></svg><span>Pengaturan Shift</span></a>
                <a class="{{ request()->routeIs('admin.offices.*') ? 'active' : '' }}" data-label="Lokasi GPS" href="{{ route('admin.offices.index') }}"><svg><use href="#i-map"/></svg><span>Lokasi GPS</span></a>
                <a class="{{ request()->routeIs('messages.*') ? 'active' : '' }}" data-label="Pesan" href="{{ route('messages.index') }}"><svg><use href="#i-mail"/></svg><span>Pesan</span>@if($unreadMessageCount)<b class="nav-count">{{ $unreadMessageCount }}</b>@endif</a>
            </div>
            <div class="nav-group"><span class="nav-group-title">Pengaturan</span>
                <a class="{{ request()->routeIs('admin.institution.*') ? 'active' : '' }}" data-label="Profil" href="{{ route('admin.institution.edit') }}"><svg><use href="#i-building"/></svg><span>Profil</span></a>
                <a class="{{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}" data-label="Riwayat Aktivitas" href="{{ route('admin.audit-logs.index') }}"><svg><use href="#i-history"/></svg><span>Riwayat Aktivitas</span></a>
            </div>
            <div class="nav-group"><span class="nav-group-title">Akun</span>
                <a class="{{ request()->routeIs('security.*') ? 'active' : '' }}" data-label="Keamanan Akun" href="{{ route('security.index') }}"><svg><use href="#i-shield"/></svg><span>Keamanan Akun</span></a>
            </div>
            @else
            <div class="nav-group"><span class="nav-group-title">Presensi</span>
                <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" data-label="Ringkasan" href="{{ route('dashboard') }}"><svg><use href="#i-home"/></svg><span>Ringkasan</span></a>
                <a class="nav-primary-action {{ request()->routeIs('attendance.create') ? 'active' : '' }}" data-label="Ambil Presensi" href="{{ route('attendance.create') }}"><svg><use href="#i-camera"/></svg><span>Ambil Presensi</span></a>
                <a class="{{ request()->routeIs('attendance.history') ? 'active' : '' }}" data-label="Riwayat Presensi" href="{{ route('attendance.history') }}"><svg><use href="#i-history"/></svg><span>Riwayat Presensi</span></a>
                <a class="{{ request()->routeIs('lkh.*') ? 'active' : '' }}" data-label="LKH" href="{{ route('lkh.index') }}"><svg><use href="#i-document"/></svg><span>LKH</span></a>
                <a class="{{ request()->routeIs('payroll.*') ? 'active' : '' }}" data-label="Slip Gaji" href="{{ route('payroll.index') }}"><svg><use href="#i-wallet"/></svg><span>Slip Gaji</span></a>
                <a class="{{ request()->routeIs('leave-requests.*') ? 'active' : '' }}" data-label="Cuti & Izin" href="{{ route('leave-requests.index') }}"><svg><use href="#i-calendar"/></svg><span>Cuti & Izin</span></a>
                <a class="{{ request()->routeIs('attendance-corrections.*') ? 'active' : '' }}" data-label="Koreksi Presensi" href="{{ route('attendance-corrections.index') }}"><svg><use href="#i-history"/></svg><span>Koreksi Presensi</span></a>
                <a class="{{ request()->routeIs('messages.*') ? 'active' : '' }}" data-label="Pesan" href="{{ route('messages.index') }}"><svg><use href="#i-mail"/></svg><span>Pesan</span>@if($unreadMessageCount)<b class="nav-count">{{ $unreadMessageCount }}</b>@endif</a>
            </div>
            <div class="nav-group"><span class="nav-group-title">Akun</span>
                <a class="{{ request()->routeIs('biodata.*') ? 'active' : '' }}" data-label="Biodata & Berkas" href="{{ route('biodata.edit') }}"><svg><use href="#i-document"/></svg><span>Biodata &amp; Berkas</span></a>
                <a class="{{ request()->routeIs('profile.*') ? 'active' : '' }}" data-label="{{ $institution->verify_face ? 'Profil & Foto Wajah' : 'Profil Saya' }}" href="{{ route('profile.edit') }}"><svg><use href="#i-user"/></svg><span>{{ $institution->verify_face ? 'Profil & Foto Wajah' : 'Profil Saya' }}</span></a>
                <a class="{{ request()->routeIs('security.*') ? 'active' : '' }}" data-label="Keamanan Akun" href="{{ route('security.index') }}"><svg><use href="#i-shield"/></svg><span>Keamanan Akun</span></a>
            </div>
            @endif
        </nav>
        <div class="sidebar-account">
            <a class="sidebar-account-summary" aria-label="Profil akun {{ auth()->user()->name }}" href="{{ auth()->user()->is_admin ? route('security.index') : route('profile.edit') }}">
            <div class="avatar">@if(auth()->user()->avatar)<img src="{{ asset('storage/'.auth()->user()->avatar) }}" alt="Foto {{ auth()->user()->name }}">@else{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}@endif</div>
            <div class="sidebar-account-copy"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->is_admin ? 'Administrator' : (auth()->user()->position ?? 'Pegawai') }}</small></div>
            </a>
            <div class="sidebar-account-actions">
                <a href="{{ route('security.index') }}"><svg aria-hidden="true"><use href="#i-shield"/></svg><span>Keamanan</span></a>
                <form method="post" action="{{ route('logout') }}">@csrf<button type="submit" aria-label="Keluar dari akun"><svg aria-hidden="true"><use href="#i-logout"/></svg><span>Keluar</span></button></form>
            </div>
        </div>
    </aside>
    <main class="main">
        <header class="topbar">
            <div><span class="eyebrow">{{ $institution->name }}</span><h1>@yield('heading', 'Selamat datang')</h1></div>
            <div class="topbar-actions"><time class="rsud-header-date" datetime="{{ now()->toDateString() }}">{{ now()->translatedFormat('l, d F Y') }}</time>
                <a class="top-profile" href="{{ auth()->user()->is_admin ? route('admin.dashboard') : route('profile.edit') }}"><span>{{ auth()->user()->department ?? 'Umum' }}</span><div class="avatar">@if(auth()->user()->avatar)<img src="{{ asset('storage/'.auth()->user()->avatar) }}" alt="Foto profil">@else{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}@endif</div></a>
                <form class="mobile-logout-form" method="post" action="{{ route('logout') }}">@csrf<button type="submit" aria-label="Keluar dari akun" title="Keluar"><b>↪</b><span>Keluar</span></button></form>
            </div>
        </header>
        <div class="content">
            @if(session('success')) <div class="alert success">✓ {{ session('success') }}</div> @endif
            @if($errors->any()) <div class="alert error"><strong>Permintaan belum dapat diproses.</strong><span>{{ $errors->first() }}</span></div> @endif
            @if(!auth()->user()->is_admin && auth()->user()->uses_default_password)
<div class="alert password-reminder" role="status">Anda masih menggunakan kata sandi awal. Untuk keamanan akun, <a href="{{ route('profile.edit') }}">ganti kata sandi melalui Profil</a>. Anda tetap dapat melakukan presensi.</div>
@endif
@yield('content')
        </div>
        <footer class="rsud-page-footer"><span>Presensi pegawai &middot; {{ $institution->name }}</span><span>Aplikasi internal kepegawaian</span></footer>
    </main>
</div>
<nav aria-label="Navigasi bawah" class="bottom-nav {{ auth()->user()->is_admin ? 'admin-bottom' : 'employee-bottom' }}">
    @if(auth()->user()->is_admin)
    <a @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><b><svg aria-hidden="true"><use href="#i-home"/></svg></b><span>Dashboard</span></a>
    <a @if(request()->routeIs('admin.reports.*')) aria-current="page" @endif class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.attendance') }}"><b><svg aria-hidden="true"><use href="#i-chart"/></svg></b><span>Laporan</span></a>
    <a @if(request()->routeIs('admin.employees.*')) aria-current="page" @endif class="{{ request()->routeIs('admin.employees.*') ? 'active' : '' }}" href="{{ route('admin.employees.index') }}"><b><svg aria-hidden="true"><use href="#i-users"/></svg></b><span>Pegawai</span></a>
    <a @if(request()->routeIs('admin.lkh.*')) aria-current="page" @endif class="{{ request()->routeIs('admin.lkh.*') ? 'active' : '' }}" href="{{ route('admin.lkh.index') }}"><b><svg aria-hidden="true"><use href="#i-document"/></svg></b><span>LKH @if($pendingLkhCount)({{ $pendingLkhCount }})@endif</span></a>
    <a @if(request()->routeIs('admin.leave-requests.*')) aria-current="page" @endif class="{{ request()->routeIs('admin.leave-requests.*') ? 'active' : '' }}" href="{{ route('admin.leave-requests.index') }}"><b><svg aria-hidden="true"><use href="#i-calendar"/></svg></b><span>Cuti/Izin</span></a>
    <a @if(request()->routeIs('messages.*')) aria-current="page" @endif class="{{ request()->routeIs('messages.*') ? 'active' : '' }}" href="{{ route('messages.index') }}"><b><svg aria-hidden="true"><use href="#i-mail"/></svg></b><span>Pesan @if($unreadMessageCount)({{ $unreadMessageCount }})@endif</span></a>
    @else
    <a @if(request()->routeIs('dashboard')) aria-current="page" @endif class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><b><svg aria-hidden="true"><use href="#i-home"/></svg></b><span>Beranda</span></a>
    <a @if(request()->routeIs('attendance.history')) aria-current="page" @endif class="{{ request()->routeIs('attendance.history') ? 'active' : '' }}" href="{{ route('attendance.history') }}"><b><svg aria-hidden="true"><use href="#i-history"/></svg></b><span>Riwayat</span></a>
    <a class="capture {{ request()->routeIs('attendance.create') ? 'active' : '' }}" href="{{ route('attendance.create') }}"><b><svg aria-hidden="true"><use href="#i-camera"/></svg></b><span>Presensi</span></a>
    <a @if(request()->routeIs('lkh.*')) aria-current="page" @endif class="{{ request()->routeIs('lkh.*') ? 'active' : '' }}" href="{{ route('lkh.index') }}"><b><svg aria-hidden="true"><use href="#i-document"/></svg></b><span>LKH</span></a>
    <a @if(request()->routeIs('leave-requests.*')) aria-current="page" @endif class="{{ request()->routeIs('leave-requests.*') ? 'active' : '' }}" href="{{ route('leave-requests.index') }}"><b><svg aria-hidden="true"><use href="#i-calendar"/></svg></b><span>Cuti/Izin</span></a>
    <a @if(request()->routeIs('messages.*')) aria-current="page" @endif class="{{ request()->routeIs('messages.*') ? 'active' : '' }}" href="{{ route('messages.index') }}"><b><svg aria-hidden="true"><use href="#i-mail"/></svg></b><span>Pesan @if($unreadMessageCount)({{ $unreadMessageCount }})@endif</span></a>
    @endif
</nav>
@stack('scripts')
<script>
document.querySelector('.sidebar-toggle')?.addEventListener('click', function () {
    const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
    this.setAttribute('aria-expanded', String(!collapsed));
    this.setAttribute('aria-label', collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar');
    this.title = collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar';
    try { localStorage.setItem('sidebar-collapsed', String(collapsed)); } catch (e) {}
});
const sidebarToggle = document.querySelector('.sidebar-toggle');
if (sidebarToggle && document.documentElement.classList.contains('sidebar-collapsed')) {
    sidebarToggle.setAttribute('aria-expanded', 'false');
    sidebarToggle.setAttribute('aria-label', 'Perluas sidebar');
    sidebarToggle.title = 'Perluas sidebar';
}
</script>
</body>
</html>

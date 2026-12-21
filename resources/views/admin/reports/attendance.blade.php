@extends('layouts.app')
@section('title', 'Laporan Presensi')
@section('heading', 'Laporan presensi')
@section('content')
<nav class="monthly-tabs" aria-label="Jenis laporan"><a class="active" aria-current="page" href="{{ route('admin.reports.attendance') }}">Data harian</a><a href="{{ route('admin.reports.monthly.index') }}">Rekap bulanan</a></nav>
<section class="report-stats">
    <article><span>Total data</span><strong>{{ $summary['total'] }}</strong></article>
    <article><span>Tepat waktu</span><strong>{{ $summary['present'] }}</strong></article>
    <article><span>Terlambat</span><strong>{{ $summary['late'] }}</strong></article>
    <article><span>Belum pulang</span><strong>{{ $summary['incomplete'] }}</strong></article>
    <article><span>Total menit terlambat</span><strong>{{ $summary['late_minutes'] }}</strong></article>
    <article><span>Konversi absen (450 menit)</span><strong>{{ $summary['absence_days'] }} hari</strong></article>
</section>
<section class="panel report-panel">
    <div class="panel-head"><div><span class="eyebrow">ADMINISTRATOR</span><h3>Filter laporan</h3></div><a class="btn primary" href="{{ route('admin.reports.attendance.csv', request()->query()) }}">↓ Unduh CSV</a></div>
    <form class="report-filter" method="get">
        <label>Dari tanggal<input type="date" name="from" value="{{ request('from', now()->startOfMonth()->toDateString()) }}"></label>
        <label>Sampai tanggal<input type="date" name="to" value="{{ request('to', now()->toDateString()) }}"></label>
        <label>Pegawai<select name="user_id"><option value="">Semua pegawai</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected(request('user_id')==$employee->id)>{{ $employee->name }} · {{ $employee->employee_id }}</option>@endforeach</select></label>
        <label>Kategori tenaga<select name="employee_category_id"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('employee_category_id')==$category->id)>{{ $category->name }}</option>@endforeach</select></label>
        <label>Departemen<select name="department"><option value="">Semua departemen</option>@foreach($departments as $department)<option @selected(request('department')==$department)>{{ $department }}</option>@endforeach</select></label>
        <label>Status<select name="status"><option value="">Semua status</option><option value="present" @selected(request('status')==='present')>Tepat waktu</option><option value="late" @selected(request('status')==='late')>Terlambat</option></select></label>
        <button class="btn secondary" type="submit">Terapkan Filter</button>
    </form>
    <div class="report-table-wrap"><table class="report-table"><thead><tr><th>Tanggal</th><th>Pegawai</th><th>Kategori</th><th>Unit</th><th>Shift</th><th>Masuk</th><th>Pulang</th><th>Telat</th><th>Wajah</th><th>Lokasi</th><th>Status</th></tr></thead><tbody>
    @forelse($attendances as $item)<tr><td><strong>{{ $item->attendance_date->format('d M Y') }}</strong></td><td><strong>{{ $item->user->name }}</strong><small>{{ $item->user->employee_id }}</small></td><td>{{ $item->user->employeeCategory?->name ?? '—' }}</td><td>{{ $item->user->department }}</td><td>{{ $item->shift?->name ?? '—' }}</td><td>{{ $item->check_in_at->format('H:i') }}</td><td>{{ $item->check_out_at?->format('H:i') ?? '—' }}</td><td>{{ $item->late_minutes }} menit</td><td>{{ $item->check_in_face_score ? number_format($item->check_in_face_score,1).'%' : '—' }}</td><td>{{ $item->check_in_location_source === 'disabled' ? 'Tidak diverifikasi' : ($item->check_in_location_source === 'office_network' ? 'Jaringan kantor' : $item->check_in_distance.' m') }}</td><td><span class="badge {{ $item->status }}">{{ $item->status==='late'?'Terlambat':'Tepat waktu' }}</span></td></tr>
    @empty<tr><td colspan="11"><div class="empty-state">Tidak ada data pada filter yang dipilih.</div></td></tr>@endforelse
    </tbody></table></div>
    <div class="pagination">{{ $attendances->links() }}</div>
</section>
@endsection

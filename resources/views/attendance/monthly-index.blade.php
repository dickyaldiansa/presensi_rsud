@extends('layouts.app')
@section('title', 'Rekap Presensi Bulanan')
@section('heading', 'Rekap presensi bulanan')
@section('content')
<nav class="monthly-tabs" aria-label="Jenis laporan"><a href="{{ route('admin.reports.attendance') }}">Data harian</a><a class="active" aria-current="page" href="{{ route('admin.reports.monthly.index', ['month' => $month]) }}">Rekap bulanan</a></nav>
<section class="panel monthly-panel">
    <div class="monthly-heading"><div><span class="eyebrow">KEPEGAWAIAN</span><h2>{{ $period['label'] }}</h2><p>{{ $employees->total() }} pegawai sesuai filter. Klik nama pegawai untuk melihat rincian harian.</p></div><div class="monthly-actions"><a class="btn secondary" href="{{ route('admin.reports.monthly.excel', request()->except('page')) }}">Unduh Excel</a><a class="btn primary" href="{{ route('admin.reports.monthly.print', request()->except('page')) }}" target="_blank" rel="noopener">Cetak / Simpan PDF</a></div></div>
    <form method="get" class="monthly-filter">
        <label>Bulan<input type="month" name="month" value="{{ $month }}" required></label>
        <label>Unit kerja<select name="department"><option value="">Semua unit</option>@foreach($departments as $department)<option value="{{ $department }}" @selected(request('department') === $department)>{{ $department === '-' ? 'Unit belum diisi' : $department }}</option>@endforeach</select></label>
        <label>Pegawai<select name="user_id"><option value="">Semua pegawai</option>@foreach($choices as $employee)<option value="{{ $employee->id }}" @selected(request('user_id') == $employee->id)>{{ $employee->name }} &middot; {{ $employee->employee_id }}</option>@endforeach</select></label>
        <button type="submit" class="btn primary">Tampilkan</button>
    </form>
    <div class="report-table-wrap"><table class="report-table monthly-summary-table"><caption class="monthly-table-caption">Rekap {{ $period['label'] }}. Hari hadir sudah termasuk hari terlambat.</caption><thead><tr><th>Pegawai / NIK</th><th>Unit / Kategori</th><th>Hadir<br>(hari)</th><th>Terlambat<br>(kali)</th><th>Terlambat datang<br>(menit)</th><th>Pulang cepat<br>(menit)</th><th>Akumulasi<br>(menit)</th><th>Cuti<br>(hari)</th><th>Izin<br>(hari)</th><th>Belum pulang<br>(hari)</th><th></th></tr></thead><tbody>
    @forelse($reports as $report)
        @php($employee = $report['employee'])
        <tr><td><a class="monthly-employee-link" href="{{ route('admin.reports.monthly.show', ['employee' => $employee->id, 'month' => $month]) }}">{{ $employee->name }}</a><small>{{ $employee->employee_id ?? '-' }}</small></td><td>{{ $employee->department ?: 'Unit belum diisi' }}<small>{{ $employee->employeeCategory?->name ?? '-' }}</small></td><td>{{ $report['summary']['present'] }}</td><td>{{ $report['summary']['late_count'] }}</td><td>{{ $report['summary']['late_minutes'] }}</td><td>{{ $report['summary']['early_leave_minutes'] }}</td><td>{{ $report['summary']['total_minutes'] }}</td><td>{{ $report['summary']['leave'] }}</td><td>{{ $report['summary']['permission'] }}</td><td>{{ $report['summary']['incomplete'] }}</td><td><a class="table-action" href="{{ route('admin.reports.monthly.show', ['employee' => $employee->id, 'month' => $month]) }}">Detail &rarr;</a></td></tr>
    @empty<tr><td colspan="11"><div class="empty-state">Tidak ada pegawai sesuai filter yang dipilih.</div></td></tr>@endforelse
    </tbody></table></div>
    <div class="pagination">{{ $employees->links() }}</div>
</section>
@include('attendance.partials.monthly-note', ['period' => $period])
@endsection

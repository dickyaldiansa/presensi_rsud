@extends('layouts.app')
@section('title', 'Detail Presensi Bulanan')
@section('heading', 'Detail presensi bulanan')
@section('content')
@php
    $employee = $report['employee'];
    $period = $report['period'];
    $excelUrl = $isAdmin ? route('admin.reports.monthly.employee.excel', ['employee' => $employee->id, 'month' => $month]) : route('attendance.history.excel', ['month' => $month]);
    $printUrl = $isAdmin ? route('admin.reports.monthly.employee.print', ['employee' => $employee->id, 'month' => $month]) : route('attendance.history.print', ['month' => $month]);
@endphp
<a class="monthly-back" href="{{ $isAdmin ? route('admin.reports.monthly.index', ['month' => $month]) : route('attendance.history') }}">&larr; {{ $isAdmin ? 'Kembali ke rekap bulanan' : 'Daftar bulan presensi' }}</a>
<section class="panel monthly-panel">
    <div class="monthly-heading"><div><span class="eyebrow">{{ $period['label'] }}</span><h2>{{ $employee->name }}</h2><p>NIK {{ $employee->employee_id ?? '-' }} &middot; {{ $employee->department ?: 'Unit belum diisi' }} &middot; {{ $employee->employeeCategory?->name ?? 'Kategori belum diisi' }}</p></div><div class="monthly-actions"><a class="btn secondary" href="{{ $excelUrl }}">Unduh Excel</a><a class="btn primary" href="{{ $printUrl }}" target="_blank" rel="noopener">Cetak / Simpan PDF</a></div></div>
    <form class="monthly-period-form" method="get"><label for="detail-month">Bulan presensi</label><input type="month" id="detail-month" name="month" value="{{ $month }}" required><button class="btn secondary" type="submit">Tampilkan</button></form>
    @include('attendance.partials.monthly-summary')
    <div class="report-table-wrap"><table class="report-table monthly-detail-table"><caption class="monthly-table-caption">{{ $period['start']->format('d-m-Y') }} s.d. {{ $period['end']->format('d-m-Y') }} &middot; Jam dalam WIB. Jam pulang lintas hari menampilkan tanggal.</caption><thead><tr><th>Tanggal</th><th>Hari</th><th>Shift</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Terlambat datang</th><th>Pulang cepat</th><th>Akumulasi</th><th>Catatan</th></tr></thead><tbody>
    @foreach($report['days'] as $day)
        <tr class="monthly-day-{{ $day['status_key'] }}"><td>{{ $day['date']->format('d M Y') }}</td><td>{{ $day['date']->translatedFormat('l') }}</td><td>{{ $day['shift'] ?? '-' }}</td><td>{{ $day['check_in']?->format('H:i') ?? '-' }}</td><td>@if($day['check_out']){{ $day['check_out']->format($day['check_out']->toDateString() === $day['date']->toDateString() ? 'H:i' : 'd/m H:i') }}@else&mdash;@endif</td><td><span class="monthly-status {{ $day['status_key'] }}">{{ $day['status'] }}</span></td><td>{{ $day['late_minutes'] !== null ? $day['late_minutes'].' menit' : '-' }}</td><td>{{ $day['early_leave_minutes'] !== null ? $day['early_leave_minutes'].' menit' : '—' }}</td><td>{{ $day['total_minutes'] !== null ? $day['total_minutes'].' menit' : '-' }}</td><td class="monthly-notes-cell">{{ $day['notes'] ?: '-' }}</td></tr>
    @endforeach
    </tbody><tfoot><tr><th colspan="6">Total bulanan</th><th>{{ $report['summary']['late_minutes'] }} menit</th><th>{{ $report['summary']['early_leave_minutes'] }} menit</th><th>{{ $report['summary']['total_minutes'] }} menit</th><th></th></tr></tfoot></table></div>
</section>
@include('attendance.partials.monthly-note', ['period' => $period])
@endsection

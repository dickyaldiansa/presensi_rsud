@extends('layouts.app')
@section('title', 'Riwayat Presensi')
@section('heading', 'Riwayat presensi saya')
@section('content')
<p><a class="btn secondary" href="{{ route('attendance-corrections.index') }}">Lupa absen? Ajukan koreksi presensi</a></p>
<section class="panel monthly-panel">
    <div class="monthly-heading"><div><span class="eyebrow">DATA PEGAWAI</span><h2>{{ $report['employee']->name }}</h2><p>NIK {{ $report['employee']->employee_id ?? '-' }} &middot; {{ $report['employee']->department ?: 'Unit belum diisi' }}</p></div><a class="btn primary" href="{{ route('attendance.history.month', ['month' => now()->format('Y-m')]) }}">Detail bulan ini &rarr;</a></div>
    <h3 class="monthly-section-title">Ringkasan {{ $report['period']['label'] }}</h3>
    @include('attendance.partials.monthly-summary')
    <p class="monthly-inline-note">Ringkasan sampai hari ini. Hari hadir sudah termasuk hari terlambat.</p>
</section>
<section class="panel monthly-panel">
    <div class="monthly-heading"><div><span class="eyebrow">RIWAYAT BULANAN</span><h2>Pilih bulan presensi</h2><p>Buka bulan untuk melihat catatan setiap tanggal dan mengunduh laporan.</p></div></div>
    <form class="monthly-period-form" action="{{ route('attendance.history.month') }}" method="get"><label for="history-month">Bulan lainnya</label><input type="month" name="month" id="history-month" value="{{ now()->format('Y-m') }}" required><button class="btn secondary" type="submit">Tampilkan</button></form>
    <div class="monthly-month-list">
        @foreach($months as $item)<a href="{{ route('attendance.history.month', ['month' => $item['value']]) }}"><span class="monthly-calendar-icon" aria-hidden="true"><svg><use href="#i-calendar"/></svg></span><span><strong>{{ $item['label'] }}</strong><small>Detail presensi per tanggal</small></span><span aria-hidden="true">&rarr;</span></a>@endforeach
    </div>
    <div class="pagination">{{ $months->links() }}</div>
</section>
@endsection

@extends('layouts.app')
@section('title', 'Persetujuan LKH')
@section('heading', 'Persetujuan lembar kerja harian')
@section('content')
<div class="lkh-page-intro"><div><span class="eyebrow">ADMINISTRATOR</span><h2>Periksa laporan kerja pegawai</h2><p>Buka dokumen sebelum menyetujui atau memberikan catatan perbaikan.</p></div><span class="lkh-intro-icon" aria-hidden="true"><svg><use href="#i-document"/></svg></span></div>
@include('lkh.partials.summary')
<section class="panel">
    <div class="panel-head"><div><span class="eyebrow">DAFTAR PENGAJUAN</span><h3>{{ $reports->total() }} LKH ditemukan</h3></div></div>
    <form method="get" class="lkh-filters lkh-admin-filters">
        <label>Nama / NIK pegawai<input type="search" name="search" value="{{ request('search') }}" maxlength="100" placeholder="Cari pegawai..."></label>
        <label>Bulan<input type="month" name="month" value="{{ request('month') }}"></label>
        <label>Status<select name="status"><option value="">Semua status</option>@foreach(\App\Models\LkhReport::STATUSES as $status => $label)<option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>@endforeach</select></label>
        <button class="btn secondary" type="submit">Tampilkan</button>
        @if(request()->filled('month') || request()->filled('status') || request()->filled('search'))<a class="lkh-reset" href="{{ route('admin.lkh.index') }}">Reset</a>@endif
    </form>
    <div class="report-table-wrap"><table class="report-table lkh-table"><thead><tr><th>Pegawai</th><th>Tanggal LKH</th><th>Dokumen</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse($reports as $report)
            <tr>
                <td><strong>{{ $report->user->name }}</strong><small>{{ $report->user->employee_id }} &middot; {{ $report->user->employeeCategory?->name ?? 'Pegawai' }}</small></td>
                <td>{{ $report->work_date->format('d M Y') }}<small>Versi {{ $report->current_revision }}</small></td>
                <td><span class="lkh-table-filename">{{ $report->latestRevision?->document_original_name }}</span><small>Dikirim {{ $report->latestRevision?->created_at->format('d M Y H:i') }}</small></td>
                <td><span class="lkh-status {{ $report->status }}">{{ $report->status_label }}</span></td>
                <td><a class="table-action" href="{{ route('admin.lkh.show', $report) }}">{{ $report->status === 'pending' ? 'Periksa LKH' : 'Lihat Detail' }} &rarr;</a></td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="lkh-empty"><h4>Tidak ada pengajuan pada daftar ini</h4><p>Pengajuan LKH dari pegawai akan tampil di sini.</p></div></td></tr>
        @endforelse
    </tbody></table></div>
    <div class="pagination">{{ $reports->links() }}</div>
</section>
@endsection

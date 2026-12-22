@extends('layouts.app')
@section('title', 'Lembar Kerja Harian')
@section('heading', 'Lembar kerja harian')
@section('content')
<div class="lkh-page-intro"><div><span class="eyebrow">LKH PEGAWAI</span><h2>Catat pekerjaan, ajukan laporan</h2><p>Unggah lembar kerja harian Anda dan pantau hasil pemeriksaan administrator.</p></div><span class="lkh-intro-icon" aria-hidden="true"><svg><use href="#i-document"/></svg></span></div>
@include('lkh.partials.summary')
<div class="lkh-layout">
    <section class="panel lkh-upload-panel">
        <div class="panel-head"><div><span class="eyebrow">PENGAJUAN BARU</span><h3>Unggah LKH</h3></div></div>
        <p class="lkh-muted">Satu LKH untuk setiap tanggal. Anda tetap dapat presensi meskipun belum mengunggah LKH.</p>
        <form method="post" action="{{ route('lkh.store') }}" enctype="multipart/form-data" class="lkh-form lkh-upload-form">
            @csrf
            <label>Tanggal LKH<input type="date" name="work_date" value="{{ old('work_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></label>
            <label>Keterangan pekerjaan<textarea name="description" rows="4" maxlength="2000" placeholder="Tuliskan ringkasan pekerjaan pada tanggal tersebut..." required>{{ old('description') }}</textarea></label>
            @include('lkh.partials.upload')
            <button class="btn primary" type="submit">Kirim untuk Persetujuan</button>
            <small class="lkh-muted">Perbaikan dokumen dapat dikirim setelah administrator meminta revisi.</small>
        </form>
    </section>
    <section class="panel lkh-list-panel">
        <div class="panel-head"><div><span class="eyebrow">PENGAJUAN SAYA</span><h3>Riwayat LKH <small>({{ $reports->total() }})</small></h3></div></div>
        <form method="get" class="lkh-filters">
            <label>Bulan<input type="month" name="month" value="{{ request('month') }}"></label>
            <label>Status<select name="status"><option value="">Semua status</option>@foreach(\App\Models\LkhReport::STATUSES as $status => $label)<option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>@endforeach</select></label>
            <button class="btn secondary" type="submit">Tampilkan</button>
            @if(request()->filled('month') || request()->filled('status'))<a href="{{ route('lkh.index') }}" class="lkh-reset">Reset</a>@endif
        </form>
        <div class="lkh-report-list">
            @forelse($reports as $report)
                <article class="lkh-report-card">
                    <div class="lkh-card-heading"><h4>{{ $report->work_date->translatedFormat('l, d F Y') }}</h4><span class="lkh-status {{ $report->status }}">{{ $report->status_label }}</span></div>
                    <p class="lkh-description">{{ $report->latestRevision?->description }}</p>
                    <div class="lkh-file-meta"><svg aria-hidden="true"><use href="#i-document"/></svg><span>{{ $report->latestRevision?->document_original_name }}</span></div>
                    @if($report->latestRevision?->review_notes)<div class="lkh-review-note"><strong>Catatan administrator</strong><p>{{ $report->latestRevision->review_notes }}</p></div>@endif
                    <div class="lkh-card-footer"><span>Versi {{ $report->current_revision }}</span><a class="btn secondary compact" href="{{ route('lkh.show', $report) }}">{{ $report->status === 'needs_revision' ? 'Lihat & Perbaiki' : 'Lihat Detail' }} <span aria-hidden="true">&rarr;</span></a></div>
                </article>
            @empty
                <div class="lkh-empty"><svg aria-hidden="true"><use href="#i-document"/></svg><h4>Belum ada LKH pada daftar ini</h4><p>Gunakan form unggah untuk mengirim laporan, atau ubah filter pencarian.</p></div>
            @endforelse
        </div>
        <div class="pagination">{{ $reports->links() }}</div>
    </section>
</div>
@endsection
@push('scripts')<script src="{{ asset('js/lkh.js') }}?v=20261222-1" defer></script>@endpush

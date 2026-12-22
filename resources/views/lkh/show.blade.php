@extends('layouts.app')
@section('title', 'Detail LKH')
@section('heading', 'Detail lembar kerja harian')
@section('content')
@php($latest = $report->revisions->first())
<a class="lkh-back" href="{{ $isAdmin ? route('admin.lkh.index') : route('lkh.index') }}">&larr; Kembali ke daftar LKH</a>
<section class="panel lkh-detail-header">
    <div><span class="eyebrow">LKH &middot; {{ $report->work_date->translatedFormat('l') }}</span><h2>{{ $report->work_date->translatedFormat('d F Y') }}</h2><p>{{ $report->user->name }} &middot; {{ $report->user->position }}</p></div>
    <div><span class="lkh-status {{ $report->status }}">{{ $report->status_label }}</span><small>Versi {{ $report->current_revision }}</small></div>
</section>
<div class="lkh-detail-layout">
    <section class="panel">
        <div class="panel-head"><div><span class="eyebrow">DOKUMEN TERBARU</span><h3>Isi laporan kerja</h3></div></div>
        <p class="lkh-description lkh-description-full">{{ $latest->description }}</p>
        <div class="lkh-document-box"><svg aria-hidden="true"><use href="#i-document"/></svg><div><strong>{{ $latest->document_original_name }}</strong><small>{{ number_format($latest->file_size / 1024, 1, ',', '.') }} KB &middot; Dikirim {{ $latest->created_at->format('d M Y H:i') }}</small></div></div>
        <div class="lkh-document-actions">
            @if($latest->mime_type === 'application/pdf')<a class="btn secondary" href="{{ route('lkh.document', ['lkhRevision' => $latest, 'preview' => 1]) }}" target="_blank" rel="noopener">Buka PDF</a>@endif
            <a class="btn secondary" href="{{ route('lkh.document', $latest) }}">Unduh Dokumen</a>
        </div>
        @if($latest->reviewed_at)
            <div class="lkh-review-note"><strong>{{ $latest->status_label }}</strong><p>{{ $latest->review_notes ?: 'Dokumen telah disetujui.' }}</p><small>Oleh {{ $latest->reviewer?->name ?? 'Administrator' }} &middot; {{ $latest->reviewed_at->format('d M Y H:i') }}</small></div>
        @endif
        @if($report->status === 'approved')<div class="lkh-info">LKH sudah disetujui. Dokumen dikunci dan tidak dapat diganti.</div>@endif
    </section>
    <aside class="lkh-detail-aside">
        @if($isAdmin && $report->status === 'pending')
            <section class="panel">
                <div class="panel-head"><h3>Pemeriksaan administrator</h3></div>
                <p class="lkh-muted">Periksa dokumen versi {{ $report->current_revision }} sebelum memberikan keputusan.</p>
                <form method="post" action="{{ route('admin.lkh.approve', $report) }}" class="lkh-form" onsubmit="return confirm('Setujui LKH ini? Dokumen akan dikunci setelah disetujui.')">
                    @csrf @method('PUT')
                    <input type="hidden" name="revision_id" value="{{ $latest->id }}">
                    <button type="submit" class="btn primary">Setujui LKH</button>
                </form>
                <form method="post" action="{{ route('admin.lkh.request-revision', $report) }}" class="lkh-form lkh-revision-request">
                    @csrf @method('PUT')
                    <input type="hidden" name="revision_id" value="{{ $latest->id }}">
                    <label>Catatan perbaikan<textarea name="review_notes" rows="4" maxlength="2000" placeholder="Jelaskan bagian yang perlu diperbaiki..." required>{{ old('review_notes') }}</textarea></label>
                    <button type="submit" class="btn secondary">Minta Perbaikan</button>
                </form>
            </section>
        @elseif(! $isAdmin && $report->status === 'needs_revision')
            <section class="panel">
                <div class="panel-head"><h3>Kirim perbaikan LKH</h3></div>
                <p class="lkh-muted">Ikuti catatan administrator, lalu unggah dokumen pengganti. Versi sebelumnya tetap tersimpan.</p>
                <form method="post" action="{{ route('lkh.revise', $report) }}" enctype="multipart/form-data" class="lkh-form lkh-upload-form">
                    @csrf
                    <input type="hidden" name="current_revision" value="{{ $report->current_revision }}">
                    <label>Keterangan pekerjaan<textarea name="description" rows="4" maxlength="2000" required>{{ old('description', $latest->description) }}</textarea></label>
                    @include('lkh.partials.upload')
                    <button type="submit" class="btn primary">Kirim Perbaikan</button>
                </form>
            </section>
        @elseif($report->status === 'pending')
            <section class="panel"><h3>Menunggu pemeriksaan</h3><p class="lkh-muted">Pengajuan sudah diterima. Hasil persetujuan atau catatan perbaikan akan tampil di halaman ini.</p></section>
        @endif
        <section class="panel">
            <div class="panel-head"><h3>Riwayat dokumen</h3></div>
            <ol class="lkh-history">
                @foreach($report->revisions as $revision)
                    <li>
                        <div class="lkh-history-heading"><strong>Versi {{ $revision->revision_number }}</strong><span class="lkh-status {{ $revision->status }}">{{ $revision->status_label }}</span></div>
                        <small>Dikirim {{ $revision->created_at->format('d M Y H:i') }}</small>
                        <a class="lkh-history-document" href="{{ route('lkh.document', $revision) }}">{{ $revision->document_original_name }}</a>
                        <p class="lkh-history-description">{{ $revision->description }}</p>
                        @if($revision->reviewed_at)<small>Diperiksa {{ $revision->reviewed_at->format('d M Y H:i') }} oleh {{ $revision->reviewer?->name ?? 'Administrator' }}</small>@endif
                        @if($revision->review_notes)<p class="lkh-history-note">{{ $revision->review_notes }}</p>@endif
                    </li>
                @endforeach
            </ol>
        </section>
    </aside>
</div>
@endsection
@push('scripts')<script src="{{ asset('js/lkh.js') }}?v=20261222-1" defer></script>@endpush

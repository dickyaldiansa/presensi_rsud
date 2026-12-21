@extends('layouts.app')
@section('title', 'Riwayat Aktivitas')
@section('heading', 'Riwayat aktivitas')
@section('content')
<section class="panel audit-panel">
    <div class="panel-head"><div><span class="eyebrow">AUDIT KEAMANAN</span><h3>Aktivitas administrator</h3><p>Catatan perubahan penting pada aplikasi instansi.</p></div></div>
    <div class="audit-list">
        @forelse($logs as $log)
        <article><span>{{ strtoupper(substr($log->user?->name ?? 'S',0,1)) }}</span><div><strong>{{ $log->description }}</strong><small>{{ $log->user?->name ?? 'Sistem' }} · {{ $log->ip_address }} · {{ $log->created_at->diffForHumans() }}</small></div><code>{{ $log->action }}</code></article>
        @empty<div class="empty-state">Belum ada aktivitas yang tercatat.</div>@endforelse
    </div>
    <div class="pagination">{{ $logs->links() }}</div>
</section>
@endsection

@extends('layouts.app')
@section('title', 'Persetujuan Koreksi Presensi')
@section('heading', 'Persetujuan koreksi presensi')
@section('content')
<section class="panel">
    <h3>Pengajuan koreksi pegawai</h3>
    <p>Periksa jam awal, jam yang diajukan, alasan, dan bukti sebelum menyetujui. Persetujuan akan memperbarui rekap; data awal tetap tersimpan dalam riwayat.</p>
    <form method="get" class="leave-admin-filter"><select name="status" aria-label="Filter status"><option value="">Semua status</option>@foreach(['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select><button class="btn secondary">Tampilkan</button></form>
    @forelse($requests as $item)
        @include('attendance-corrections.item', ['admin' => true])
    @empty<p class="empty-state">Tidak ada pengajuan pada filter ini.</p>@endforelse
    <div class="pagination">{{ $requests->links() }}</div>
</section>
@endsection

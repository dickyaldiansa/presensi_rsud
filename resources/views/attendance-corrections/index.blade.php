@extends('layouts.app')
@section('title', 'Koreksi Presensi')
@section('heading', 'Pengajuan koreksi lupa absen')
@section('content')
<div class="leave-layout correction-layout">
    <section class="panel leave-form-panel">
        <h3>Ajukan koreksi presensi</h3>
        <p>Isi waktu kehadiran sebenarnya. Pengajuan tidak mengubah presensi sebelum disetujui administrator.</p>
        <form method="post" action="{{ route('attendance-corrections.store') }}" enctype="multipart/form-data" class="leave-form" id="correction-form">
            @csrf
            <label>Tanggal presensi<input type="date" name="attendance_date" value="{{ old('attendance_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></label>
            <label>Jenis kelupaan<select name="type" id="correction-type" required>
                @foreach(['check_out' => 'Lupa absen pulang', 'check_in' => 'Lupa absen masuk', 'both' => 'Lupa absen masuk dan pulang'] as $value => $label)
                <option value="{{ $value }}" @selected(old('type', 'check_out') === $value)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label>Shift kerja<select name="shift_id"><option value="">Gunakan shift pada catatan presensi</option>
                @foreach($shifts as $shift)<option value="{{ $shift->id }}" @selected((string) old('shift_id', auth()->user()->shift_id) === (string) $shift->id)>{{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }})</option>@endforeach
            </select><small>Wajib dipilih jika belum ada catatan masuk. Catatan yang sudah ada tetap memakai shift awal.</small></label>
            <label id="correction-in-label">Jam masuk sebenarnya<input type="datetime-local" name="requested_check_in_at" value="{{ old('requested_check_in_at') }}"><small>Tanggal masuk harus sama dengan tanggal presensi.</small></label>
            <label id="correction-out-label">Jam pulang sebenarnya<input type="datetime-local" name="requested_check_out_at" value="{{ old('requested_check_out_at') }}"><small>Untuk shift malam, pilih tanggal pulang pada hari berikutnya.</small></label>
            <label>Alasan<textarea name="reason" rows="4" minlength="10" maxlength="1000" required>{{ old('reason') }}</textarea></label>
            <label>Bukti pendukung (opsional)<input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png"><small>PDF, JPG, atau PNG, maksimal 5 MB.</small></label>
            <button class="btn primary full">Kirim Pengajuan Koreksi</button>
        </form>
    </section>
    <section class="panel"><h3>Riwayat pengajuan saya</h3>
        @forelse($requests as $item)
            @include('attendance-corrections.item', ['admin' => false])
        @empty<p class="empty-state">Belum ada pengajuan koreksi.</p>@endforelse
        <div class="pagination">{{ $requests->links() }}</div>
    </section>
</div>
@endsection
@push('scripts')
<script>
(() => {
    const type = document.getElementById('correction-type');
    function update() {
        for (const [part, value] of [['in', 'check_in'], ['out', 'check_out']]) {
            const label = document.getElementById(`correction-${part}-label`);
            const active = type.value === value || type.value === 'both';
            label.hidden = !active;
            label.querySelector('input').disabled = !active;
            label.querySelector('input').required = active;
        }
    }
    type.addEventListener('change', update);
    update();
})();
</script>
@endpush

@extends('layouts.app')
@section('title', 'Cuti & Izin')
@section('heading', 'Pengajuan cuti dan izin')
@section('content')
<div class="leave-layout">
    <section class="panel leave-form-panel">
        <div><span class="eyebrow">FORMULIR PENGAJUAN</span><h3>Permohonan cuti atau izin</h3><p>Lengkapi data berikut dengan benar. Pengajuan akan dikirim kepada administrator untuk ditinjau.</p></div>
        <div class="leave-employee-summary">
            <span class="employee-mini-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
            <div><small>PEMOHON</small><strong>{{ auth()->user()->name }}</strong><span>{{ auth()->user()->employee_id }} · {{ auth()->user()->position ?? 'Pegawai' }}</span></div>
        </div>
        <form method="post" action="{{ route('leave-requests.store') }}" enctype="multipart/form-data" class="leave-form">@csrf
            <div class="leave-section-title"><b>1</b><span><strong>Jenis permohonan</strong><small>Pilih kategori yang sesuai</small></span></div>
            <div class="leave-two-columns">
                <label>Jenis pengajuan<select id="leave-type" name="type" required><option value="">Pilih jenis pengajuan</option><option value="leave" @selected(old('type')==='leave')>Cuti</option><option value="permission" @selected(old('type')==='permission')>Izin tidak masuk</option></select></label>
                <label id="leave-category-field">Jenis cuti<select id="leave-category" name="leave_category"><option value="">Pilih jenis cuti</option><option value="annual" @selected(old('leave_category')==='annual')>Cuti Tahunan</option><option value="sick" @selected(old('leave_category')==='sick')>Cuti Sakit</option><option value="maternity" @selected(old('leave_category')==='maternity')>Cuti Melahirkan</option><option value="important" @selected(old('leave_category')==='important')>Cuti Alasan Penting</option><option value="extended" @selected(old('leave_category')==='extended')>Cuti Besar</option><option value="unpaid" @selected(old('leave_category')==='unpaid')>Cuti di Luar Tanggungan</option></select></label>
            </div>

            <div class="leave-section-title"><b>2</b><span><strong>Periode pengajuan</strong><small>Tentukan tanggal mulai dan selesai</small></span></div>
            <div class="leave-dates"><label>Tanggal mulai<input id="leave-start" type="date" name="start_date" value="{{ old('start_date') }}" min="{{ today()->format('Y-m-d') }}" required></label><label>Tanggal selesai<input id="leave-end" type="date" name="end_date" value="{{ old('end_date') }}" min="{{ today()->format('Y-m-d') }}" required></label></div>
            <output id="leave-duration" class="leave-duration"><b>0 hari</b><span>Durasi dihitung berdasarkan hari kalender.</span></output>

            <div class="leave-section-title"><b>3</b><span><strong>Detail permohonan</strong><small>Berikan informasi yang cukup untuk peninjauan</small></span></div>
            <label>Alasan pengajuan<textarea name="reason" rows="4" maxlength="1000" placeholder="Jelaskan alasan pengajuan secara jelas..." required>{{ old('reason') }}</textarea><small>Minimal 10 karakter.</small></label>
            <div class="leave-two-columns">
                <label>Nomor yang dapat dihubungi<input type="tel" name="contact_phone" value="{{ old('contact_phone', auth()->user()->phone ?? '') }}" maxlength="25" placeholder="Contoh: 0812 3456 7890" required></label>
                <label id="leave-address-field">Alamat selama cuti<input id="leave-address" name="address_during_leave" value="{{ old('address_during_leave') }}" maxlength="500" placeholder="Alamat selama menjalani cuti"></label>
            </div>
            <label>Rencana pelimpahan pekerjaan <span class="optional-tag">Opsional</span><textarea name="handover_notes" rows="3" maxlength="1000" placeholder="Tuliskan pekerjaan yang perlu dialihkan dan kepada siapa...">{{ old('handover_notes') }}</textarea></label>

            <div class="leave-section-title"><b>4</b><span><strong>Dokumen pendukung</strong><small>Wajib untuk izin; disarankan untuk cuti sakit atau alasan penting</small></span></div>
            <label class="leave-file-field"><span>Surat atau dokumen pendukung</span><small>PDF, JPG, atau PNG · maksimal 5 MB</small><input id="leave-attachment" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png"><span id="leave-file-name" class="leave-file-name">Belum ada dokumen dipilih</span></label>
            <label class="leave-confirmation"><input type="checkbox" required><span>Saya menyatakan bahwa data yang diisi benar dan dapat dipertanggungjawabkan.</span></label>
            <button class="btn primary full leave-submit" type="submit">Kirim Pengajuan untuk Ditinjau</button>
        </form>
    </section>
    <section class="panel leave-history-panel">
        <div class="panel-head"><div><span class="eyebrow">RIWAYAT</span><h3>Pengajuan saya</h3></div></div>
        <div class="leave-list">
        @forelse($requests as $item)
            <article>
                <div class="leave-item-head"><span class="leave-type {{ $item->type }}">{{ $item->category_label }}</span><span class="leave-status {{ $item->status }}">{{ ['pending'=>'Menunggu','approved'=>'Disetujui','rejected'=>'Ditolak','cancelled'=>'Dibatalkan'][$item->status] ?? $item->status }}</span></div>
                <h4>{{ $item->start_date->format('d M Y') }} – {{ $item->end_date->format('d M Y') }}</h4><small>{{ $item->duration_days }} hari</small><p>{{ $item->reason }}</p>
                @if($item->review_notes)<div class="review-note"><strong>Catatan administrator</strong>{{ $item->review_notes }}</div>@endif
                <div class="leave-item-actions">@if($item->attachment_path)<a href="{{ route('leave-requests.document',$item) }}">Lihat dokumen</a>@endif @if($item->status==='pending')<form method="post" action="{{ route('leave-requests.destroy',$item) }}" onsubmit="return confirm('Batalkan pengajuan ini?')">@csrf @method('DELETE')<button type="submit">Batalkan</button></form>@endif</div>
            </article>
        @empty<div class="empty-state">Belum ada pengajuan cuti atau izin.</div>@endforelse
        </div>
        <div class="pagination">{{ $requests->links() }}</div>
    </section>
</div>
@endsection
@push('scripts')
<script>
(function () {
    const type = document.getElementById('leave-type');
    const categoryField = document.getElementById('leave-category-field');
    const category = document.getElementById('leave-category');
    const addressField = document.getElementById('leave-address-field');
    const address = document.getElementById('leave-address');
    const start = document.getElementById('leave-start');
    const end = document.getElementById('leave-end');
    const duration = document.getElementById('leave-duration');
    const attachment = document.getElementById('leave-attachment');
    const fileName = document.getElementById('leave-file-name');

    function syncType() {
        const isLeave = type.value === 'leave';
        categoryField.hidden = !isLeave;
        category.required = isLeave;
        addressField.hidden = !isLeave;
        address.required = isLeave;
        if (!isLeave) { category.value = ''; address.value = ''; }
    }
    function syncDuration() {
        end.min = start.value || @json(today()->format('Y-m-d'));
        if (!start.value || !end.value) { duration.querySelector('b').textContent = '0 hari'; return; }
        const days = Math.floor((new Date(end.value + 'T00:00:00') - new Date(start.value + 'T00:00:00')) / 86400000) + 1;
        duration.querySelector('b').textContent = days > 0 ? days + ' hari' : 'Tanggal tidak valid';
    }
    type.addEventListener('change', syncType);
    start.addEventListener('change', syncDuration);
    end.addEventListener('change', syncDuration);
    attachment.addEventListener('change', function () { fileName.textContent = this.files[0]?.name || 'Belum ada dokumen dipilih'; });
    syncType(); syncDuration();
})();
</script>
@endpush

@extends('layouts.app')
@section('title', 'Pengaturan Shift')
@section('heading', 'Pengaturan shift kerja')
@section('content')
@include('admin.shifts.categories')
@if($mappings->isNotEmpty())
<section class="panel shift-mappings-panel" aria-labelledby="shift-mappings-title">
    <div class="shift-mappings-heading">
        <div><span class="eyebrow">KELOMPOK KERJA</span><h3 id="shift-mappings-title">Pemetaan jabatan ke kelompok kerja</h3><p>Kelompok kerja menentukan pilihan shift saat pegawai presensi. Nama jabatan asli tetap dipertahankan.</p></div>
        <span class="shift-mappings-count">{{ $mappings->count() }} jabatan</span>
    </div>
    <form method="post" action="{{ route('admin.shifts.mappings.update') }}">@csrf @method('PUT')
        <div class="report-table-wrap shift-mappings-scroll" role="region" aria-label="Daftar pemetaan jabatan" tabindex="0"><table class="report-table shift-mappings-table"><thead><tr><th scope="col">Jabatan</th><th scope="col">Kelompok kerja</th></tr></thead><tbody>
        @foreach($mappings as $mapping)
        <tr><td><label for="job-mapping-{{ $mapping->id }}">{{ $mapping->jabatan }}</label></td><td><select id="job-mapping-{{ $mapping->id }}" name="mappings[{{ $mapping->id }}]"><option value="">Belum dipetakan</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('mappings.'.$mapping->id, $mapping->employee_category_id)==$category->id)>{{ $category->name }}</option>@endforeach</select></td></tr>
        @endforeach
        </tbody></table></div>
        <div class="shift-mappings-footer"><p>Periksa kelompok kerja setiap jabatan sebelum menyimpan perubahan.</p><button class="btn primary" type="submit">Simpan Pemetaan Jabatan</button></div>
    </form>
</section>
@endif
<section class="panel shift-settings-panel">
    <div class="panel-head"><div><span class="eyebrow">JADWAL KERJA</span><h3>Kelola shift dan jam kerja</h3></div><button class="btn primary" type="button" onclick="document.getElementById('new-shift').showModal()">＋ Tambah Shift</button></div>
    <p class="settings-intro">Nama, jam kerja, dan toleransi dapat disesuaikan. Perubahan berlaku untuk seluruh pegawai yang menggunakan shift tersebut.</p>
    @if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('admin.shifts.update') }}">@csrf @method('PUT')
        <div class="hospital-shift-groups">
        @foreach($categories as $category)
            @php($categoryShifts = $shifts->where('employee_category_id', $category->id))
            <section class="hospital-shift-group">
                <div class="shift-group-head">
                    <div><span class="category-mark">{{ strtoupper(substr($category->name, 0, 1)) }}</span><div><h4>{{ $category->name }}</h4><small>{{ $categoryShifts->count() }} shift tersedia</small></div></div>
                    <button class="btn secondary compact" type="button" onclick="openShiftDialog({{ $category->id }})">＋ Tambah untuk {{ $category->name }}</button>
                </div>
                @if($categoryShifts->isEmpty())
                    <div class="category-empty">Belum ada shift untuk {{ strtolower($category->name) }}. Tambahkan jadwal sesuai kebutuhan unit instansi.</div>
                @else
                <div class="shift-card-grid">
            @foreach($categoryShifts as $shift)
            <article class="shift-card shift-tone-{{ $loop->index % 3 }}">
                <div class="shift-card-head"><span class="shift-symbol">{{ ['☀','◐','☾'][$loop->index % 3] }}</span><label class="shift-name-field"><span>NAMA SHIFT</span><input name="shifts[{{ $shift->id }}][name]" value="{{ old('shifts.'.$shift->id.'.name',$shift->name) }}" maxlength="50" required></label></div>
                <label class="shift-category-field">Kategori tenaga<select name="shifts[{{ $shift->id }}][employee_category_id]" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('shifts.'.$shift->id.'.employee_category_id',$shift->employee_category_id)==$category->id)>{{ $category->name }}</option>@endforeach</select></label>
                <div class="shift-time-fields">
                    <label>Jam mulai<input type="time" name="shifts[{{ $shift->id }}][start_time]" value="{{ old('shifts.'.$shift->id.'.start_time',substr($shift->start_time,0,5)) }}" required></label>
                    <span class="time-arrow">→</span>
                    <label>Jam selesai<input type="time" name="shifts[{{ $shift->id }}][end_time]" value="{{ old('shifts.'.$shift->id.'.end_time',substr($shift->end_time,0,5)) }}" required></label>
                </div>
                <label class="tolerance-field">Toleransi keterlambatan<div><input type="number" min="0" max="60" name="shifts[{{ $shift->id }}][late_tolerance_minutes]" value="{{ old('shifts.'.$shift->id.'.late_tolerance_minutes',$shift->late_tolerance_minutes) }}" required><span>menit</span></div></label>
                <div class="shift-card-footer"><small>{{ $shift->employeeCategory?->name ?? 'Tanpa kategori' }} · {{ $shift->users_count }} pegawai · {{ $shift->attendances_count }} presensi</small><button type="submit" form="delete-shift-{{ $shift->id }}" class="delete-shift" @disabled($shift->users_count || $shift->attendances_count) title="{{ $shift->users_count || $shift->attendances_count ? 'Shift masih digunakan' : 'Hapus shift' }}">Hapus</button></div>
            </article>
            @endforeach
                </div>
                @endif
            </section>
        @endforeach
        </div>
        <div class="shift-save"><span>Pastikan nama dan jam sudah sesuai sebelum menyimpan.</span><button class="btn primary" type="submit">Simpan Semua Perubahan</button></div>
    </form>
    @foreach($shifts as $shift)<form id="delete-shift-{{ $shift->id }}" method="post" action="{{ route('admin.shifts.destroy',$shift) }}" onsubmit="return confirm('Hapus shift {{ addslashes($shift->name) }}?')">@csrf @method('DELETE')</form>@endforeach
</section>
<dialog id="new-shift" class="shift-dialog">
    <form method="post" action="{{ route('admin.shifts.store') }}">@csrf
        <div class="dialog-head"><div><span class="eyebrow">SHIFT BARU</span><h3>Tambah shift kerja</h3></div><button type="button" onclick="this.closest('dialog').close()">×</button></div>
        <label>Kategori tenaga<select name="employee_category_id" required><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('employee_category_id')==$category->id)>{{ $category->name }}</option>@endforeach</select></label>
        <label>Nama shift<input name="name" value="{{ old('name') }}" maxlength="50" placeholder="Contoh: Jaga Pagi" required></label>
        <div class="dialog-times"><label>Jam mulai<input type="time" name="start_time" value="{{ old('start_time') }}" required></label><label>Jam selesai<input type="time" name="end_time" value="{{ old('end_time') }}" required></label></div>
        <label>Toleransi keterlambatan<div class="input-suffix"><input type="number" name="late_tolerance_minutes" value="{{ old('late_tolerance_minutes',5) }}" min="0" max="60" required><span>menit</span></div></label>
        <div class="dialog-actions"><button class="btn secondary" type="button" onclick="this.closest('dialog').close()">Batal</button><button class="btn primary" type="submit">Tambah Shift</button></div>
    </form>
</dialog>
<script>
function openShiftDialog(categoryId) {
    const dialog = document.getElementById('new-shift');
    dialog.querySelector('[name="employee_category_id"]').value = String(categoryId || '');
    dialog.showModal();
}
</script>
@endsection

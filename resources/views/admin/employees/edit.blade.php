@extends('layouts.app')
@section('title', 'Edit Pegawai')
@section('heading', 'Perbarui data pegawai')
@section('content')
<section class="panel bio-shortcut"><div class="panel-head"><h3>Biodata dan berkas kepegawaian</h3><a class="btn secondary" href="{{ route('admin.employees.biodata', $employee) }}">Lihat Biodata &amp; Berkas &rarr;</a></div></section>
@if($employee->pendingFacePhotoRequest)
<section class="panel face-review-panel">
    <div class="panel-head"><div><span class="eyebrow">VALIDASI BIOMETRIK</span><h3>Pengajuan foto wajah menunggu pemeriksaan</h3></div><span class="face-pending">Menunggu validasi</span></div>
    <p>Pastikan wajah sesuai dengan identitas pegawai. Persetujuan akan menjadikan foto baru sebagai referensi presensi.</p>
    <div class="face-review-photos">
        <figure><div>@if($employee->avatar)<img src="{{ asset('storage/'.$employee->avatar) }}" alt="Foto referensi lama">@else<span>Belum ada</span>@endif</div><figcaption>Referensi aktif saat ini</figcaption></figure>
        <span class="review-arrow">→</span>
        <figure><div><img src="{{ asset('storage/'.$employee->pendingFacePhotoRequest->photo_path) }}" alt="Foto pengajuan baru"></div><figcaption>Foto pengajuan baru</figcaption></figure>
    </div>
    <div class="face-review-actions">
        <form method="post" action="{{ route('admin.face-photos.reject',$employee->pendingFacePhotoRequest) }}">@csrf @method('PUT')<input name="review_notes" maxlength="500" placeholder="Alasan penolakan (wajib)" required><button class="btn danger" type="submit">Tolak Foto</button></form>
        <form method="post" action="{{ route('admin.face-photos.approve',$employee->pendingFacePhotoRequest) }}" onsubmit="return confirm('Setujui foto ini sebagai referensi wajah pegawai?')">@csrf @method('PUT')<button class="btn primary" type="submit">✓ Setujui Foto Wajah</button></form>
    </div>
</section>
@endif
@if($employee->pegawai && ! $employee->pegawai->ktp_valid)<div class="alert error">Nomor KTP dari Excel belum berformat 16 digit. Akun tetap dapat login menggunakan NIK yang tercatat. Koreksi NIK setelah identitas yang benar tersedia. Periksa identitas sebelum mengubah digit.</div>@endif
@if($employee->pegawai)
<section class="panel"><h3>Data sumber resmi</h3><dl>
<dt>Nomor registrasi</dt><dd>{{ $employee->pegawai->no_reg }}</dd>
<dt>Status pegawai</dt><dd>{{ $employee->pegawai->status_pegawai }}</dd>
<dt>Tempat / tanggal lahir</dt><dd>{{ $employee->pegawai->tempat_lahir }} / {{ $employee->pegawai->tanggal_lahir?->format('d-m-Y') ?? 'Perlu diperiksa' }}</dd>
<dt>Pendidikan</dt><dd>{{ $employee->pegawai->pendidikan }}</dd>
<dt>TMT</dt><dd>{{ $employee->pegawai->tmt?->format('d-m-Y') ?? 'Perlu diperiksa' }}</dd>
<dt>Alamat</dt><dd>{{ $employee->pegawai->alamat }}</dd>
<dt>Nomor HP</dt><dd>{{ $employee->pegawai->no_hp }}</dd>
<dt>Email kontak</dt><dd>{{ $employee->pegawai->email }}</dd>
</dl></section>
@endif
<div class="employee-edit-grid">
    <aside class="profile-card compact"><div class="profile-photo-large">@if($employee->avatar)<img src="{{ asset('storage/'.$employee->avatar) }}" alt="">@else<span>{{ strtoupper(substr($employee->name,0,1)) }}</span>@endif</div><h2>{{ $employee->name }}</h2><p>{{ $employee->employee_id }}</p><a href="{{ route('admin.employees.index') }}">← Kembali ke daftar</a></aside>
    <section class="panel"><div class="panel-head"><div><span class="eyebrow">DATA KEPEGAWAIAN</span><h3>Informasi pegawai</h3></div></div>
        @if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('admin.employees.update',$employee) }}" class="register-form">@csrf @method('PUT')
            <label>Nama lengkap<input name="name" value="{{ old('name',$employee->name) }}" required></label><label>NIK / Nomor KTP<input name="employee_id" value="{{ old('employee_id',$employee->employee_id ?? $employee->pegawai?->no_ktp) }}" required></label>
            @if($employee->pegawai)
            <label>Tempat lahir<input name="tempat_lahir" value="{{ old('tempat_lahir', $employee->pegawai->tempat_lahir) }}" maxlength="255"></label>
            <label>Tanggal lahir<input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $employee->pegawai->tanggal_lahir?->format('Y-m-d')) }}" max="{{ today()->toDateString() }}"></label>
            <label class="span-2">Pendidikan<input name="pendidikan" value="{{ old('pendidikan', $employee->pegawai->pendidikan) }}" maxlength="255"></label>
            @endif
            <label>Email<input type="email" name="email" value="{{ old('email',$employee->email) }}" required></label><label>Jabatan<input name="position" value="{{ old('position',$employee->position) }}" required></label>
            <label>Kategori tenaga<select class="category-select" name="employee_category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('employee_category_id',$employee->employee_category_id)==$category->id)>{{ $category->name }}</option>@endforeach</select></label>
            <label class="span-2">Departemen<input name="department" value="{{ old('department',$employee->department) }}" required></label>
            <label>Lokasi kerja<select name="office_id" required>@foreach($offices as $office)<option value="{{ $office->id }}" @selected(old('office_id',$employee->office_id)==$office->id)>{{ $office->name }}</option>@endforeach</select></label>
            <label>Shift acuan (opsional)<select class="shift-select" name="shift_id"><option value="">Pegawai memilih saat presensi masuk</option>@foreach($shifts as $shift)<option data-category="{{ $shift->employee_category_id }}" value="{{ $shift->id }}" @selected(old('shift_id',$employee->shift_id)==$shift->id)>{{ $shift->name }} ({{ substr($shift->start_time,0,5) }}–{{ substr($shift->end_time,0,5) }})</option>@endforeach</select></label>
            <label>Kata sandi baru <small>(opsional)</small><input type="password" name="password" placeholder="Biarkan kosong jika tidak diubah"></label><label>Konfirmasi kata sandi<input type="password" name="password_confirmation"></label>
            <div class="span-2 edit-actions"><a class="btn secondary" href="{{ route('admin.employees.index') }}">Batal</a><button class="btn primary" type="submit">Simpan Perubahan</button></div>
        </form>
    </section>
</div>
@endsection
@push('scripts')<script src="{{ asset('js/shift-filter.js') }}"></script>@endpush

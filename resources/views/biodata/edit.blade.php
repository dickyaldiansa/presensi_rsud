@extends('layouts.app')
@section('title', 'Biodata & Berkas')
@section('heading', $isAdmin ? 'Biodata dan berkas pegawai' : 'Biodata dan berkas saya')
@section('content')
@php($pegawai = $employee->pegawai)
@php($types = \App\Models\EmployeeDocument::TYPES)
@php($uploadedTypes = collect(array_keys($types))->filter(fn ($type) => $documents->get($type, collect())->isNotEmpty())->count())
@php($tab = request('tab') === 'berkas' ? 'berkas' : 'biodata')
@php($editingIdentity = ! $isAdmin && $pegawai && (request()->boolean('edit') || old('_bio_form') === 'identity'))
@if($isAdmin)<a class="bio-back" href="{{ route('admin.employees.index') }}">&larr; Kembali ke data pegawai</a>@endif
<section class="panel bio-hero">
    <div class="bio-person"><span class="bio-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($employee->name, 0, 1)) }}</span><div><span class="eyebrow">{{ $isAdmin ? 'DATA PEGAWAI' : 'AKUN PEGAWAI' }}</span><h2>{{ $employee->name }}</h2><p>{{ $employee->position ?: 'Pegawai' }} &middot; {{ $employee->department ?: 'Belum ditentukan' }}</p></div></div>
    <div class="bio-progress"><strong>{{ $uploadedTypes }}<span>/{{ count($types) }}</span></strong><small>jenis berkas sudah diunggah</small></div>
</section>
<nav class="bio-tabs" aria-label="Bagian biodata dan berkas">
    <a class="{{ $tab === 'biodata' ? 'active' : '' }}" @if($tab === 'biodata') aria-current="page" @endif href="{{ $isAdmin ? route('admin.employees.biodata', $employee) : route('biodata.edit') }}">Biodata Pegawai</a>
    <a class="{{ $tab === 'berkas' ? 'active' : '' }}" @if($tab === 'berkas') aria-current="page" @endif href="{{ $isAdmin ? route('admin.employees.biodata', ['employee' => $employee, 'tab' => 'berkas']) : route('biodata.edit', ['tab' => 'berkas']) }}">Berkas Kepegawaian <span>{{ $documents->flatten(1)->count() }}</span></a>
</nav>
@if($tab === 'biodata')
<div class="bio-layout">
    <section class="panel">
        <div class="panel-head bio-identity-heading"><div><span class="eyebrow">IDENTITAS & KEPEGAWAIAN</span><h3>Data biodata</h3></div>
            @if(! $isAdmin && $pegawai && ! $editingIdentity)<a class="btn secondary" href="{{ route('biodata.edit', ['edit' => 1]) }}">Edit Data</a>@endif
        </div>
        @if($editingIdentity)
            <form method="post" action="{{ route('biodata.identity.update') }}" class="bio-form bio-identity-form">
                @csrf @method('PUT')
                <input type="hidden" name="_bio_form" value="identity">
                <div class="bio-identity-fields">
                    <label>Nama lengkap<input name="nama" maxlength="100" value="{{ old('nama', $employee->name) }}" autocomplete="name" required>@error('nama')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label>NIK / Nomor KTP<input name="no_ktp" inputmode="numeric" maxlength="32" value="{{ old('no_ktp', $pegawai->no_ktp ?: $employee->employee_id) }}" required><small>Jika NIK diganti, gunakan 16 digit angka. NIK baru juga menjadi username login Anda.</small>@error('no_ktp')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label>Tempat lahir<input name="tempat_lahir" maxlength="255" value="{{ old('tempat_lahir', $pegawai->tempat_lahir) }}"></label>
                    <label>Tanggal lahir<input name="tanggal_lahir" type="date" max="{{ today()->toDateString() }}" value="{{ old('tanggal_lahir', $pegawai->tanggal_lahir?->format('Y-m-d')) }}">@error('tanggal_lahir')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="bio-identity-education">Pendidikan<input name="pendidikan" maxlength="255" value="{{ old('pendidikan', $pegawai->pendidikan) }}" placeholder="Contoh: S1 Keperawatan"></label>
                </div>
                <div class="bio-identity-actions"><button type="submit" class="btn primary">Simpan Perubahan</button><a class="btn secondary" href="{{ route('biodata.edit') }}">Batal</a></div>
            </form>
        @endif
        <dl class="bio-details">
            @unless($editingIdentity)
            <div><dt>Nama lengkap</dt><dd>{{ $employee->name }}</dd></div>
            <div><dt>NIK / Nomor KTP</dt><dd>{{ $pegawai?->no_ktp ?: $employee->employee_id ?: 'Belum diisi' }}</dd></div>
            <div><dt>Tempat lahir</dt><dd>{{ $pegawai?->tempat_lahir ?: 'Belum diisi' }}</dd></div>
            <div><dt>Tanggal lahir</dt><dd>{{ $pegawai?->tanggal_lahir?->translatedFormat('d F Y') ?: 'Belum diisi' }}</dd></div>
            <div><dt>Pendidikan</dt><dd>{{ $pegawai?->pendidikan ?: 'Belum diisi' }}</dd></div>
            @endunless
            <div><dt>Nomor registrasi</dt><dd>{{ $pegawai?->no_reg ?: 'Belum diisi' }}</dd></div>
            <div><dt>Status pegawai</dt><dd>{{ $pegawai?->status_pegawai ?: 'Belum diisi' }}</dd></div>
            <div><dt>Terhitung mulai tanggal</dt><dd>{{ $pegawai?->tmt?->translatedFormat('d F Y') ?: 'Belum diisi' }}</dd></div>
            <div><dt>Jabatan</dt><dd>{{ $employee->position ?: 'Belum diatur' }}</dd></div>
            <div><dt>Kelompok kerja</dt><dd>{{ $employee->employeeCategory?->name ?: 'Belum diatur' }}</dd></div>
            <div><dt>Departemen</dt><dd>{{ $employee->department ?: 'Belum diatur' }}</dd></div>
            <div><dt>Lokasi kerja</dt><dd>{{ $employee->office?->name ?: 'Belum diatur' }}</dd></div>
        </dl>
        <div class="bio-info">{{ $isAdmin ? 'Koreksi identitas dan pengaturan kerja dapat dilakukan melalui Edit Pegawai.' : 'Nama, NIK, tempat dan tanggal lahir, serta pendidikan dapat diperbarui melalui Edit Data. Untuk pengaturan kerja, hubungi administrator.' }}</div>
        @if($isAdmin)<a class="btn secondary" href="{{ route('admin.employees.edit', $employee) }}">Edit Pegawai</a>@endif
    </section>
    <aside class="panel bio-contact-panel">
        <div class="panel-head"><div><span class="eyebrow">ALAMAT & KONTAK</span><h3>{{ $isAdmin ? 'Kontak pegawai' : 'Perbarui kontak saya' }}</h3></div></div>
        @if($isAdmin)
            <dl class="bio-details bio-contact-details"><div><dt>Alamat</dt><dd>{{ $pegawai?->alamat ?: 'Belum diisi' }}</dd></div><div><dt>Nomor HP</dt><dd>{{ $pegawai?->no_hp ?: 'Belum diisi' }}</dd></div><div><dt>Email kontak</dt><dd>{{ $pegawai?->email ?: 'Belum diisi' }}</dd></div></dl>
        @elseif($pegawai)
            <p class="bio-muted">Perubahan alamat dan kontak langsung tersimpan dalam biodata Anda.</p>
            <form method="post" action="{{ route('biodata.update') }}" class="bio-form">@csrf @method('PUT')
                <label>Alamat tempat tinggal<textarea name="alamat" rows="4" maxlength="2000" autocomplete="street-address">{{ old('alamat', $pegawai->alamat) }}</textarea></label>
                <label>Nomor HP<input name="no_hp" type="tel" maxlength="30" autocomplete="tel" value="{{ old('no_hp', $pegawai->no_hp) }}" placeholder="Contoh: 081234567890"></label>
                <label>Email kontak<input name="email" type="email" maxlength="255" autocomplete="email" value="{{ old('email', $pegawai->email) }}" placeholder="nama@email.com"><small>Digunakan sebagai kontak kepegawaian. Username tetap nomor KTP Anda.</small></label>
                <button class="btn primary" type="submit">Simpan Biodata Kontak</button>
            </form>
        @else
            <div class="bio-info">Biodata resmi belum terhubung. Hubungi administrator untuk melengkapi data pegawai.</div>
        @endif
        @unless($isAdmin)<a class="bio-profile-link" href="{{ route('profile.edit') }}">Profil dan keamanan kata sandi &rarr;</a>@endunless
    </aside>
</div>
@else
<div class="bio-info bio-documents-intro">{{ $isAdmin ? 'Berkas langsung tersimpan setelah diunggah pegawai. Anda dapat membuka atau mengunduhnya tanpa proses verifikasi.' : 'Unggah berkas PDF, JPG, atau PNG maksimal 10 MB per dokumen. Berkas langsung tersimpan tanpa verifikasi admin dan tidak menghalangi presensi.' }}</div>
<div class="bio-document-grid">
    @foreach($types as $type => $definition)
        @php($items = $documents->get($type, collect()))
        <section class="panel bio-document-category" id="berkas-{{ $type }}">
            <div class="bio-category-heading"><div><span class="eyebrow">BERKAS PEGAWAI</span><h3>{{ $definition['label'] }}</h3></div><span class="bio-document-status {{ $items->isNotEmpty() ? 'uploaded' : 'missing' }}">{{ $items->isNotEmpty() ? 'Sudah Diunggah' : 'Belum Diunggah' }}</span></div>
            <p class="bio-muted">{{ $definition['hint'] }}</p>
            @forelse($items as $document)
                <article class="bio-document">
                    <div class="bio-document-heading"><svg aria-hidden="true"><use href="#i-document"/></svg><div><h4>{{ $document->title }}</h4><p>{{ $document->original_name }}</p></div></div>
                    <small class="bio-document-meta">{{ number_format($document->file_size / 1024, 1, ',', '.') }} KB &middot; Diperbarui {{ $document->updated_at->format('d M Y H:i') }}</small>
                    <div class="bio-document-actions"><a class="btn secondary compact" href="{{ route('biodata.documents.show', ['employeeDocument' => $document, 'preview' => 1]) }}" target="_blank" rel="noopener">Lihat Berkas</a><a class="btn secondary compact" href="{{ route('biodata.documents.show', $document) }}">Unduh</a></div>
                    @unless($isAdmin)
                        <details class="bio-replace" @if((int) old('document_id') === $document->id) open @endif><summary>Ganti Berkas</summary>
                            <form method="post" action="{{ route('biodata.documents.replace', $document) }}" enctype="multipart/form-data" class="bio-form bio-upload-form">
                                @csrf @method('PUT')
                                <input type="hidden" name="version" value="{{ $document->version }}"><input type="hidden" name="document_id" value="{{ $document->id }}">
                                <label>Nama / keterangan berkas<input name="title" value="{{ (int) old('document_id') === $document->id ? old('title', $document->title) : $document->title }}" maxlength="150"></label>
                                @include('biodata.partials.file-input')
                                <button type="submit" class="btn primary">Simpan Berkas Pengganti</button>
                            </form>
                        </details>
                    @endunless
                </article>
            @empty
                <div class="bio-document-empty"><svg aria-hidden="true"><use href="#i-document"/></svg><span>Belum ada berkas {{ mb_strtolower($definition['label']) }}.</span></div>
            @endforelse
            @if(! $isAdmin && ($definition['multiple'] || $items->isEmpty()))
                <details class="bio-new-upload" @if(old('type') === $type && ! old('document_id')) open @endif><summary>{{ $items->isEmpty() ? 'Unggah' : 'Tambah' }} {{ $definition['label'] }}</summary>
                    <form method="post" action="{{ route('biodata.documents.store') }}" enctype="multipart/form-data" class="bio-form bio-upload-form">
                        @csrf<input type="hidden" name="type" value="{{ $type }}">
                        <label>Nama / keterangan berkas <small>Opsional</small><input name="title" value="{{ old('type') === $type ? old('title') : '' }}" maxlength="150" placeholder="{{ $type === 'ijazah' ? 'Contoh: Ijazah S1 Keperawatan' : 'Keterangan singkat berkas' }}"></label>
                        @include('biodata.partials.file-input')
                        <button class="btn primary" type="submit">Unggah Berkas</button>
                    </form>
                </details>
            @endif
        </section>
    @endforeach
</div>
@endif
@endsection
@push('scripts')<script src="{{ asset('js/biodata.js') }}?v=20261222-1" defer></script>@endpush

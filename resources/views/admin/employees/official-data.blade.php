@php($official = $employee->pegawai)
<section class="panel official-data-panel" id="data-sumber-resmi" aria-labelledby="official-data-title">
    <div class="official-data-heading"><div><span class="eyebrow">DATA KEPEGAWAIAN</span><h3 id="official-data-title">Data sumber resmi</h3><p>Identitas, status kepegawaian, dan kontak pegawai yang tercatat.</p></div><span class="official-data-badge">{{ $official->status_pegawai ?: 'Status belum diisi' }}</span></div>
    <dl class="bio-details official-data-grid">
        <div><dt>Nomor registrasi</dt><dd>{{ $official->no_reg ?: 'Belum diisi' }}</dd></div>
        <div><dt>Status pegawai</dt><dd>{{ $official->status_pegawai ?: 'Belum diisi' }}</dd></div>
        <div><dt>TMT</dt><dd>{{ $official->tmt?->format('d-m-Y') ?? 'Belum diisi' }}</dd></div>
        <div><dt>Tempat lahir</dt><dd>{{ $official->tempat_lahir ?: 'Belum diisi' }}</dd></div>
        <div><dt>Tanggal lahir</dt><dd>{{ $official->tanggal_lahir?->format('d-m-Y') ?? 'Belum diisi' }}</dd></div>
        <div><dt>Pendidikan</dt><dd>{{ $official->pendidikan ?: 'Belum diisi' }}</dd></div>
        <div><dt>Nomor HP</dt><dd>{{ $official->no_hp ?: 'Belum diisi' }}</dd></div>
        <div><dt>Email kontak</dt><dd>{{ $official->email ?: 'Belum diisi' }}</dd></div>
        <div class="official-data-address"><dt>Alamat</dt><dd>{{ $official->alamat ?: 'Belum diisi' }}</dd></div>
    </dl>
    <details class="official-data-editor" @if($errors->official->any()) open @endif>
        <summary>Edit data sumber resmi</summary>
        <form method="post" action="{{ route('admin.employees.official.update', $employee) }}" class="bio-form">
            @csrf @method('PUT')
            <p class="official-data-help">Email kontak digunakan untuk data kepegawaian. Email akun login dapat diubah pada formulir Informasi pegawai.</p>
            @if($errors->official->any())<div class="alert error" role="alert">{{ $errors->official->first() }}</div>@endif
            <div class="official-data-fields">
                <label>Nomor registrasi<input name="no_reg" value="{{ old('no_reg', $official->no_reg) }}" maxlength="255"></label>
                <label>Status pegawai<input name="status_pegawai" value="{{ old('status_pegawai', $official->status_pegawai) }}" maxlength="255" placeholder="Contoh: PEGAWAI BLUD"></label>
                <label>TMT<input type="date" name="tmt" value="{{ old('tmt', $official->tmt?->format('Y-m-d')) }}"></label>
                <label>Tempat lahir<input name="tempat_lahir" value="{{ $errors->official->any() ? old('tempat_lahir') : $official->tempat_lahir }}" maxlength="255"></label>
                <label>Tanggal lahir<input type="date" name="tanggal_lahir" value="{{ $errors->official->any() ? old('tanggal_lahir') : $official->tanggal_lahir?->format('Y-m-d') }}" max="{{ today()->toDateString() }}"></label>
                <label>Pendidikan<input name="pendidikan" value="{{ $errors->official->any() ? old('pendidikan') : $official->pendidikan }}" maxlength="255"></label>
                <label>Nomor HP<input type="tel" name="no_hp" value="{{ old('no_hp', $official->no_hp) }}" maxlength="100"></label>
                <label>Email kontak<input type="email" name="contact_email" value="{{ old('contact_email', $official->email) }}" maxlength="255"></label>
                <label class="official-data-address">Alamat<textarea name="alamat" rows="3" maxlength="5000">{{ old('alamat', $official->alamat) }}</textarea></label>
            </div>
            <div class="official-data-actions"><button class="btn secondary" type="button" onclick="this.closest('details').open = false">Batal</button><button class="btn primary" type="submit">Simpan Data Sumber Resmi</button></div>
        </form>
    </details>
</section>

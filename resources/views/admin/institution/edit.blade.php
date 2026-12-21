@extends('layouts.app')
@section('title', 'Profil')
@section('heading', 'Profil instansi dan presensi')
@section('content')
<div class="company-profile-layout">
    <section class="panel company-profile-panel">
        <div class="company-profile-head">
            <div class="company-mark">@if($institution->logo_path)<img src="{{ asset('storage/'.$institution->logo_path) }}" alt="Logo {{ $institution->name }}">@else<span>{{ strtoupper(substr($institution->name, 0, 1)) }}</span>@endif</div>
            <div>
                <span class="eyebrow">ADMINISTRASI</span>
                <h3>Identitas instansi</h3>
                <p>Informasi ini ditampilkan kepada seluruh pengguna aplikasi.</p>
            </div>
            <span class="company-status">● Aktif</span>
        </div>

        <form method="post" action="{{ route('admin.institution.update') }}" class="company-settings-form" enctype="multipart/form-data">
            @csrf
            @method('put')

            <div class="company-logo-field">
                <div id="company-logo-preview" class="company-logo-preview">
                    @if($institution->logo_path)
                        <img src="{{ asset('storage/'.$institution->logo_path) }}" alt="Logo {{ $institution->name }}">
                    @else
                        <span>{{ strtoupper(substr($institution->name, 0, 1)) }}</span>
                    @endif
                </div>
                <div>
                    <strong>Logo</strong>
                    <p>Gunakan logo resmi rumah sakit. JPG, PNG, atau WebP, minimal 100 × 100 piksel dan maksimal 2 MB.</p>
                    <div class="company-logo-actions">
                        <label class="company-logo-picker">
                            <input id="company-logo-input" type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            <span>{{ $institution->logo_path ? 'Ganti logo' : 'Pilih logo' }}</span>
                        </label>
                        @if($institution->logo_path)
                            <label class="remove-logo-check"><input type="checkbox" name="remove_logo" value="1"><span>Hapus logo saat disimpan</span></label>
                        @endif
                    </div>
                </div>
            </div>

            <label>
                <span>Nama instansi</span>
                <input name="name" value="{{ old('name', $institution->name) }}" maxlength="150" required>
            </label>

            <label class="company-field-wide">
                <span>Alamat instansi</span>
                <textarea name="address" rows="4" maxlength="500" placeholder="Masukkan alamat lengkap instansi">{{ old('address', $institution->address) }}</textarea>
                <small>Maksimal 500 karakter.</small>
            </label>

            <section class="attendance-settings" aria-labelledby="verification-heading">
                <div class="attendance-settings-head">
                    <div><span class="eyebrow">PENGATURAN PRESENSI</span><h3 id="verification-heading">Metode verifikasi</h3></div>
                    <p>Atur pemeriksaan yang wajib dilalui pegawai saat presensi.</p>
                </div>
                <label class="verification-option">
                    <span><strong>Verifikasi wajah</strong><small id="verify-face-description">Cocokkan swafoto dengan foto profil yang telah disetujui administrator. Jika nonaktif, kamera dan foto tidak diperlukan.</small></span>
                    <input type="hidden" name="verify_face" value="0">
                    <input class="verification-toggle" type="checkbox" name="verify_face" value="1" role="switch" aria-describedby="verify-face-description" @checked(old('verify_face', $institution->verify_face))>
                </label>
                <label class="verification-option">
                    <span><strong>Verifikasi geolocation</strong><small id="verify-location-description">Pastikan koordinat perangkat berada di dalam radius lokasi kerja.</small></span>
                    <input type="hidden" name="verify_geolocation" value="0">
                    <input class="verification-toggle" type="checkbox" name="verify_geolocation" value="1" role="switch" aria-describedby="verify-location-description" @checked(old('verify_geolocation', $institution->verify_geolocation))>
                </label>
            </section>

            <div class="company-form-actions">
                <span>Perubahan berlaku untuk tampilan seluruh pengguna.</span>
                <button class="btn primary" type="submit">Simpan Profil</button>
            </div>
        </form>
    </section>

    <aside class="panel company-security-panel">
        <div>
            <span class="eyebrow">CATATAN PENGATURAN</span>
            <h3>Ketentuan presensi pegawai</h3>
            <p>Pengaturan pada halaman ini berlaku untuk seluruh pegawai {{ $institution->name }}.</p>
        </div>
        <dl class="rsud-settings-notes">
            <div><dt>Verifikasi wajah</dt><dd>Jika aktif, pegawai wajib mengambil swafoto dan memiliki foto referensi yang disetujui. Jika nonaktif, kamera, swafoto, dan pengajuan foto tidak diperlukan.</dd></div>
            <div><dt>Verifikasi lokasi</dt><dd>Jika aktif, lokasi pegawai diperiksa terhadap lokasi kerja yang ditetapkan. Radius diatur melalui menu Lokasi GPS.</dd></div>
        </dl>
    </aside>
</div>
@endsection
@push('scripts')
<script>
document.getElementById('company-logo-input')?.addEventListener('change', function (event) {
    const file = event.target.files[0];
    if (!file) return;
    const preview = document.getElementById('company-logo-preview');
    const image = document.createElement('img');
    image.alt = 'Preview logo instansi';
    image.src = URL.createObjectURL(file);
    image.onload = function () { URL.revokeObjectURL(image.src); };
    preview.replaceChildren(image);
});
</script>
@endpush

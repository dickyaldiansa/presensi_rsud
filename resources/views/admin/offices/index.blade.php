@extends('layouts.app')
@section('title', 'Pengaturan Lokasi GPS')
@section('heading', 'Pengaturan lokasi GPS')
@section('content')
<section class="panel office-settings-panel">
    <div class="panel-head"><div><span class="eyebrow">AREA PRESENSI</span><h3>Koordinat dan radius lokasi kerja</h3></div><button class="btn primary" type="button" onclick="document.getElementById('new-office').showModal()">＋ Tambah Lokasi</button></div>
    <p class="settings-intro">Pegawai hanya dapat melakukan presensi di dalam radius lokasi yang ditentukan. Pastikan koordinat pusat menggunakan posisi yang akurat.</p>
    <div class="office-settings-grid">
    @foreach($offices as $office)
        <form class="office-setting-card" method="post" action="{{ route('admin.offices.update',$office) }}">@csrf @method('PUT')
            <div class="office-card-head"><div><span class="office-pin">⌖</span><div><strong>{{ $office->name }}</strong><small>{{ $office->users_count }} pegawai terhubung</small></div></div><label class="active-switch"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($office->is_active)><span>Aktif</span></label></div>
            <label>Nama lokasi<input name="name" value="{{ old('name',$office->name) }}" maxlength="100" required></label>
            <label>Alamat<textarea name="address" rows="2" maxlength="500">{{ old('address',$office->address) }}</textarea></label>
            <div class="coordinate-fields"><label>Latitude<input class="latitude-input" type="number" step="0.0000001" min="-90" max="90" name="latitude" value="{{ old('latitude',$office->latitude) }}" required></label><label>Longitude<input class="longitude-input" type="number" step="0.0000001" min="-180" max="180" name="longitude" value="{{ old('longitude',$office->longitude) }}" required></label></div>
            <label>Radius presensi<div class="radius-input"><input type="number" min="20" max="5000" name="radius_meters" value="{{ old('radius_meters',$office->radius_meters) }}" required><span>meter</span></div></label>
            <output class="gps-fill-status">Koordinat pusat: {{ number_format($office->latitude,7) }}, {{ number_format($office->longitude,7) }}</output>
            <div class="office-card-actions"><button class="btn secondary" type="button" onclick="locateForForm(this)">◎ Ambil Posisi Perangkat</button><a class="map-link" href="{{ route('device-test') }}">Uji GPS</a><a class="map-link" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat={{ $office->latitude }}&mlon={{ $office->longitude }}#map=18/{{ $office->latitude }}/{{ $office->longitude }}">Lihat peta ↗</a><button class="btn primary" type="submit">Simpan</button></div>
        </form>
    @endforeach
    </div>
</section>
<dialog id="new-office" class="shift-dialog office-dialog"><form method="post" action="{{ route('admin.offices.store') }}">@csrf
    <div class="dialog-head"><div><span class="eyebrow">LOKASI BARU</span><h3>Tambah area presensi</h3></div><button type="button" onclick="this.closest('dialog').close()">×</button></div><input type="hidden" name="is_active" value="1">
    <label>Nama lokasi<input name="name" maxlength="100" placeholder="Contoh: Gedung Rawat Inap" required></label><label>Alamat<textarea name="address" rows="3" maxlength="500" placeholder="Alamat lengkap lokasi"></textarea></label>
    <div class="coordinate-fields"><label>Latitude<input class="latitude-input" type="number" step="0.0000001" min="-90" max="90" name="latitude" required></label><label>Longitude<input class="longitude-input" type="number" step="0.0000001" min="-180" max="180" name="longitude" required></label></div>
    <label>Radius presensi<div class="radius-input"><input type="number" min="20" max="5000" name="radius_meters" value="250" required><span>meter</span></div></label><output class="gps-fill-status">Koordinat belum diambil.</output><button class="btn secondary full" type="button" onclick="locateForForm(this)">◎ Ambil Posisi Perangkat</button>
    <div class="dialog-actions"><button class="btn secondary" type="button" onclick="this.closest('dialog').close()">Batal</button><button class="btn primary" type="submit">Tambah Lokasi</button></div>
</form></dialog>
@endsection
@push('scripts')<script>
function locateForForm(button){const form=button.closest('form'),status=form.querySelector('.gps-fill-status');button.disabled=true;status.textContent='Mencari koordinat dengan akurasi tinggi...';if(!navigator.geolocation){status.textContent='GPS tidak tersedia pada browser ini.';button.disabled=false;return}navigator.geolocation.getCurrentPosition(position=>{const accuracy=Math.round(position.coords.accuracy);if(accuracy>150){status.textContent=`Koordinat tidak digunakan karena akurasi hanya ±${accuracy} meter. Batas maksimal ±150 meter.`;status.className='gps-fill-status error';button.disabled=false;return}form.querySelector('.latitude-input').value=position.coords.latitude.toFixed(7);form.querySelector('.longitude-input').value=position.coords.longitude.toFixed(7);status.textContent=`Koordinat terisi · akurasi ±${accuracy} meter`;status.className='gps-fill-status success';button.disabled=false},error=>{status.textContent='Gagal mengambil lokasi: '+error.message+(window.isSecureContext?'':' · buka Uji GPS dan aktifkan secure origin untuk HTTP');status.className='gps-fill-status error';button.disabled=false},{enableHighAccuracy:true,timeout:20000,maximumAge:0})}
</script>@endpush

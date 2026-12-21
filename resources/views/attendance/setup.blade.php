@extends('layouts.app')
@section('title', 'Persiapan Presensi')
@section('heading', 'Persiapan presensi')
@section('content')
<section class="panel attendance-setup-panel" aria-labelledby="setup-heading">
    <span class="attendance-setup-symbol" aria-hidden="true"><svg><use href="#i-clock"/></svg></span>
    <span class="eyebrow">PENGATURAN PEGAWAI</span>
    <h2 id="setup-heading">Presensi Anda belum siap</h2>
    <p class="attendance-setup-intro">@if(!$user->office && !$hasAvailableShift)Lokasi kerja dan pilihan shift sesuai kategori Anda belum tersedia.@elseif(!$hasAvailableShift)Belum ada pilihan shift yang sesuai dengan kategori pegawai Anda.@else Lokasi kerja Anda belum ditetapkan.@endif Hubungi administrator presensi untuk melengkapi pengaturan akun Anda.</p>

    <dl class="attendance-setup-checklist">
        <div><dt>Lokasi kerja</dt><dd>@if($user->office)<span class="setup-ready">{{ $user->office->name }}</span>@else<span class="setup-pending">Belum diatur administrator</span>@endif</dd></div>
        <div><dt>Shift kerja</dt><dd>@if($hasAvailableShift)<span class="setup-ready">Pilih saat presensi masuk</span>@else<span class="setup-pending">Belum tersedia untuk kategori pegawai</span>@endif</dd></div>
        @if($institution->verify_face)
        <div><dt>Foto referensi wajah</dt><dd>@if($hasFaceReference)<span class="setup-ready">Sudah disetujui</span>@elseif($user->pendingFacePhotoRequest)<span class="setup-pending">Menunggu persetujuan administrator</span>@else<a href="{{ route('profile.edit') }}">Ajukan foto wajah &rarr;</a>@endif</dd></div>
        @endif
    </dl>

    <div class="attendance-setup-help"><strong>Informasi untuk administrator</strong><p>Buka <b>Data Pegawai &rarr; Periksa / Edit</b> untuk memeriksa lokasi kerja dan kategori pegawai. Pastikan kategori tersebut memiliki pilihan di menu <b>Pengaturan Shift</b>. Akun: <b>{{ $user->name }}</b> &middot; NIK <b>{{ $user->employee_id ?? '-' }}</b>.</p></div>
    <div class="attendance-setup-actions"><a class="btn primary" href="{{ route('dashboard') }}">Kembali ke beranda</a><a class="btn secondary" href="{{ route('attendance.create') }}">Periksa kembali</a></div>
    <p class="attendance-setup-footnote">Setelah pengaturan dilengkapi administrator, Anda dapat membuka presensi kembali.</p>
</section>
@endsection

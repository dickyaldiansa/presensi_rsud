@extends('layouts.app')
@section('title', 'Ambil Presensi')
@section('heading', $attendance ? 'Presensi pulang' : 'Presensi masuk')
@section('content')
<div class="capture-layout {{ !$institution->verify_face ? 'attendance-without-camera' : '' }}">
    @if($institution->verify_face)
    <section class="camera-panel">
        <div class="panel-head"><div><span class="eyebrow">VERIFIKASI WAJAH</span><h3>Ambil foto langsung</h3></div><span id="camera-status" class="badge neutral">Menyiapkan kamera</span></div>
        <div class="camera-frame">
            <video id="camera" autoplay muted playsinline></video><canvas id="snapshot" hidden></canvas>
            <div class="face-guide"><span></span></div>
            <div class="camera-hint" id="camera-hint">Posisikan wajah di dalam bingkai</div>
        </div>
        <label class="http-camera-fallback" id="attendance-camera-fallback" hidden><input type="file" id="attendance-camera-input" accept="image/*" capture="user"><span aria-hidden="true">&#9678;</span><strong>Buka Kamera HP</strong><small>Ambil foto dengan kamera perangkat.</small></label>
        <button type="button" class="btn secondary full" id="capture-btn" disabled>Ambil foto</button>
    </section>
    @endif
    <section class="verify-panel">
        <div><span class="eyebrow">LOKASI KERJA</span><h3>{{ $user->office->name }}</h3><p>{{ $user->office->address }}</p></div>
        @if($institution->verify_geolocation)
        <div class="location-card"><span class="location-icon" aria-hidden="true">&#8982;</span><div><strong id="location-title">Mencari lokasi Anda...</strong><span id="location-detail">Izinkan akses GPS pada browser</span></div><span id="location-state" class="spinner"></span></div>
        <button class="retry-location" id="retry-location" type="button">Perbarui akurasi GPS</button>
        <div class="location-meta"><span>Radius diizinkan<strong>{{ $user->office->radius_meters }} meter</strong></span><span>Akurasi GPS<strong id="accuracy">&mdash;</strong></span></div>
        @endif
        @if($institution->verify_face)
        <div class="face-status-card"><span class="location-icon" aria-hidden="true">&#9673;</span><div><strong id="face-title">Memuat model pengenal wajah...</strong><span id="face-detail">Referensi: foto profil {{ $user->name }}</span></div><span id="face-state" class="spinner"></span></div>
        @endif
        <form method="post" action="{{ route('attendance.store') }}" id="attendance-form"
            data-verify-face="{{ $institution->verify_face ? '1' : '0' }}"
            data-verify-geolocation="{{ $institution->verify_geolocation ? '1' : '0' }}"
            data-office-latitude="{{ $user->office->latitude }}" data-office-longitude="{{ $user->office->longitude }}" data-office-radius="{{ $user->office->radius_meters }}"
            data-shift-locked="{{ $attendance ? '1' : '0' }}"
            @if($institution->verify_face) data-model-url="{{ asset('models') }}" data-reference-url="{{ asset('storage/'.$user->avatar) }}" @endif
            @if($institution->verify_geolocation) data-network-url="{{ route('attendance.network') }}" @endif>
            @csrf
            @if($attendance)
            <div class="attendance-selected-shift"><span>Shift kerja</span><strong>{{ $attendance->shift->name }}</strong><span>{{ substr($attendance->shift->start_time, 0, 5) }}&ndash;{{ substr($attendance->shift->end_time, 0, 5) }} WIB</span><small>Dikunci sejak presensi masuk {{ $attendance->check_in_at->format('d M H:i') }}</small></div>
            <input type="hidden" name="shift_id" value="{{ $attendance->shift_id }}">
            @else
            <label class="attendance-shift-label" for="attendance-shift">Shift kerja</label>
            <select name="shift_id" id="attendance-shift" required aria-describedby="shift-help">
                <option value="">Pilih shift kerja</option>
                @foreach($shifts as $shift)
                <option value="{{ $shift->id }}" @selected((string) old('shift_id', $user->shift_id) === (string) $shift->id)>{{ $shift->name }} &middot; {{ substr($shift->start_time, 0, 5) }}&ndash;{{ substr($shift->end_time, 0, 5) }} WIB</option>
                @endforeach
            </select>
            <p id="shift-help" class="attendance-shift-help">Pilih sesuai jadwal kerja Anda. Shift tidak dapat diganti setelah presensi masuk.</p>
            @endif
            @if($institution->verify_geolocation)
            <input type="hidden" name="latitude" id="latitude"><input type="hidden" name="longitude" id="longitude"><input type="hidden" name="accuracy" id="accuracy-input"><input type="hidden" name="location_source" id="location-source" value="gps">
            @endif
            @if($institution->verify_face)
            <input type="hidden" name="photo" id="photo"><input type="hidden" name="face_distance" id="face-distance"><input type="hidden" name="face_score" id="face-score">
            @endif
            <button class="btn primary full submit-attendance" id="submit-btn" disabled>{{ $attendance ? 'Konfirmasi Presensi Pulang' : 'Konfirmasi Presensi Masuk' }} <span aria-hidden="true">&rarr;</span></button>
        </form>
        <p class="secure-note">Pastikan shift dan lokasi kerja sesuai sebelum mengirim presensi.</p>
    </section>
</div>
@endsection
@push('scripts')
@if($institution->verify_face)
<script src="{{ asset('js/face-api.min.js') }}"></script>
@endif
<script src="{{ asset('js/attendance.js') }}?v=20261229-1"></script>
@endpush

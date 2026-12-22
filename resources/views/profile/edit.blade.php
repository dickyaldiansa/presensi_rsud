@extends('layouts.app')
@section('title', $institution->verify_face ? 'Profil & Wajah' : 'Profil Pegawai')
@section('heading', 'Profil pegawai')
@section('content')
<section class="panel bio-shortcut"><div class="panel-head"><div><span class="eyebrow">DATA DIRI & DOKUMEN</span><h3>Biodata dan berkas kepegawaian</h3></div><a class="btn secondary" href="{{ route('biodata.edit') }}">Buka Biodata &amp; Berkas &rarr;</a></div><p class="bio-muted">Perbarui alamat dan kontak, serta unggah KTP, ijazah, transkrip nilai, dan berkas lainnya.</p></section>
<div class="profile-grid {{ !$institution->verify_face ? 'profile-without-face' : '' }}">
    <div class="profile-side">
        <section class="profile-card">
            <div class="profile-photo-large">@if($user->avatar)<img src="{{ asset('storage/'.$user->avatar) }}" alt="Foto profil {{ $user->name }}">@else<span>{{ strtoupper(substr($user->name, 0, 1)) }}</span>@endif</div>
            <h2>{{ $user->name }}</h2><p>{{ $user->position ?? 'Pegawai' }}</p>
            <div class="profile-identity"><span>NIK<strong>{{ $user->employee_id ?? '-' }}</strong></span><span>Kategori tenaga<strong>{{ $user->employeeCategory?->name ?? '-' }}</strong></span><span>Departemen<strong>{{ $user->department ?? '-' }}</strong></span><span>Lokasi kerja<strong>{{ $user->office?->name ?? '-' }}</strong></span><span>Shift kerja<strong>@if($user->shift){{ $user->shift->name }} · {{ substr($user->shift->start_time,0,5) }}–{{ substr($user->shift->end_time,0,5) }}@else—@endif</strong></span></div>
        </section>
        <section class="panel password-settings">
            <div class="password-settings-head"><span class="password-icon">◇</span><div><span class="eyebrow">KEAMANAN AKUN</span><h3>Ganti kata sandi</h3></div></div>
            <p>Gunakan kombinasi huruf dan angka yang tidak mudah ditebak.</p>
            <form method="post" action="{{ route('profile.password.update') }}" class="password-form">
                @csrf @method('put')
                <label>Kata sandi saat ini<div class="password-input"><input type="password" name="current_password" autocomplete="current-password" required><button type="button" aria-label="Tampilkan kata sandi">◎</button></div></label>
                <label>Kata sandi baru<div class="password-input"><input type="password" name="password" minlength="8" autocomplete="new-password" required><button type="button" aria-label="Tampilkan kata sandi">◎</button></div><small>Minimal 8 karakter, mengandung huruf dan angka.</small></label>
                <label>Konfirmasi kata sandi baru<div class="password-input"><input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required><button type="button" aria-label="Tampilkan kata sandi">◎</button></div></label>
                <button class="btn primary full" type="submit">Perbarui Kata Sandi</button>
            </form>
        </section>
    </div>
    @if($institution->verify_face)
    <section class="panel photo-settings">
        <div><span class="eyebrow">REFERENSI VERIFIKASI</span><h3>Pengajuan foto wajah</h3><p>Foto harus diambil langsung melalui kamera dan baru dapat digunakan untuk presensi setelah disetujui administrator.</p><a class="btn secondary" href="{{ route('device-test') }}">Uji Kamera & GPS</a></div>
        @if($user->pendingFacePhotoRequest)
            <div class="face-approval-state pending"><strong>Menunggu validasi administrator</strong><span>Pengajuan {{ $user->pendingFacePhotoRequest->created_at->diffForHumans() }}. Anda belum dapat mengirim foto lain.</span></div>
            <div class="pending-photo-preview"><img src="{{ asset('storage/'.$user->pendingFacePhotoRequest->photo_path) }}" alt="Foto menunggu validasi"><small>Foto pengajuan</small></div>
        @else
            @if($user->avatar)
                <div class="face-approval-state approved"><strong>✓ Foto referensi telah disetujui</strong><span>Aktif sejak {{ $user->profile_photo_verified_at?->diffForHumans() }}. Foto lama tetap aktif selama pengajuan pengganti diperiksa.</span></div>
            @elseif($user->facePhotoRequests->first()?->status === 'rejected')
                <div class="face-approval-state rejected"><strong>Pengajuan terakhir ditolak</strong><span>{{ $user->facePhotoRequests->first()->review_notes }}</span></div>
            @endif
            <div class="photo-requirements"><strong>Ketentuan foto</strong><ul><li>Diambil langsung dari kamera</li><li>Hanya terdapat satu wajah</li><li>Wajah menghadap lurus</li><li>Tanpa masker atau filter</li></ul></div>
            <form method="post" action="{{ route('profile.photo.update') }}" id="photo-form">@csrf @method('PUT')
                <div class="enrollment-camera"><video id="profile-camera" autoplay playsinline muted></video><canvas id="profile-canvas" hidden></canvas><div class="face-guide"></div></div>
                <label class="http-camera-fallback" id="http-camera-fallback"><input type="file" id="http-camera-input" accept="image/*" capture="user"><span>◎</span><strong>Buka Kamera HP</strong><small>Gunakan tombol ini saat live preview tidak tampil melalui alamat IP HTTP</small></label>
                <input type="hidden" name="photo" id="photo-data" required>
                <p class="upload-validation" id="camera-status">Mengaktifkan kamera dan model deteksi wajah...</p>
                <div class="camera-actions"><button class="btn secondary" id="retake-photo" type="button" hidden>Ambil Ulang</button><button class="btn primary" id="capture-photo" type="button" disabled>Ambil Foto</button><button class="btn primary" id="submit-photo" type="submit" disabled>Ajukan ke Administrator</button></div>
            </form>
        @endif
        @if($user->facePhotoRequests->isNotEmpty())
        <div class="photo-request-history"><strong>Riwayat pengajuan</strong>@foreach($user->facePhotoRequests as $item)<div><span>{{ $item->created_at->format('d M Y H:i') }}</span><b class="request-{{ $item->status }}">{{ ['pending'=>'Menunggu','approved'=>'Disetujui','rejected'=>'Ditolak'][$item->status] ?? $item->status }}</b></div>@endforeach</div>
        @endif
    </section>
    @endif
</div>
@endsection
@if($institution->verify_face && !$user->pendingFacePhotoRequest)
@push('scripts')
<script src="{{ asset('js/face-api.min.js') }}"></script>
<script>
const video=document.getElementById('profile-camera');
const canvas=document.getElementById('profile-canvas');
const capture=document.getElementById('capture-photo');
const retake=document.getElementById('retake-photo');
const submit=document.getElementById('submit-photo');
const photoData=document.getElementById('photo-data');
const statusText=document.getElementById('camera-status');
const fallback=document.getElementById('http-camera-fallback');
const fallbackInput=document.getElementById('http-camera-input');
let stream,modelReady=false,fallbackMode=false;
function showHttpFallback(){fallbackMode=true;fallback.hidden=false;capture.hidden=true;capture.disabled=true;statusText.textContent='Akses HTTP: tekan “Buka Kamera HP” untuk mengambil foto.';statusText.className='upload-validation'}
async function startEnrollment(){
    try{
        await faceapi.nets.tinyFaceDetector.loadFromUri(@json(asset('models')));
        modelReady=true;
        stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'user',width:{ideal:720},height:{ideal:720}},audio:false});
        video.srcObject=stream;capture.disabled=false;statusText.textContent='Posisikan wajah di dalam bingkai lalu ambil foto.';
    }catch(e){if(modelReady){showHttpFallback()}else{statusText.textContent='Model deteksi wajah gagal dimuat. Muat ulang halaman.';statusText.className='upload-validation invalid'}}
}
capture.addEventListener('click',async()=>{
    if(!modelReady)return;
    canvas.width=video.videoWidth;canvas.height=video.videoHeight;canvas.getContext('2d').drawImage(video,0,0);statusText.textContent='Memeriksa wajah...';
    const faces=await faceapi.detectAllFaces(canvas,new faceapi.TinyFaceDetectorOptions({inputSize:320,scoreThreshold:.55}));
    if(faces.length!==1){statusText.textContent=faces.length?'Foto ditolak: pastikan hanya ada satu wajah.':'Wajah tidak terdeteksi. Perbaiki posisi dan pencahayaan.';statusText.className='upload-validation invalid';return}
    photoData.value=canvas.toDataURL('image/jpeg',.9);video.hidden=true;canvas.hidden=false;capture.hidden=true;retake.hidden=false;submit.disabled=false;statusText.textContent='✓ Satu wajah terdeteksi. Foto siap diajukan.';statusText.className='upload-validation valid';
});
fallbackInput.addEventListener('change',async()=>{
    const file=fallbackInput.files[0];if(!file||!modelReady)return;statusText.textContent='Memeriksa foto dari kamera HP...';
    const image=await faceapi.bufferToImage(file),size=Math.min(image.naturalWidth,image.naturalHeight),sx=(image.naturalWidth-size)/2,sy=(image.naturalHeight-size)/2;
    canvas.width=600;canvas.height=600;canvas.getContext('2d').drawImage(image,sx,sy,size,size,0,0,600,600);
    const faces=await faceapi.detectAllFaces(canvas,new faceapi.TinyFaceDetectorOptions({inputSize:320,scoreThreshold:.55}));
    if(faces.length!==1){statusText.textContent=faces.length?'Foto ditolak: pastikan hanya ada satu wajah.':'Wajah tidak terdeteksi. Ambil ulang dengan pencahayaan lebih baik.';statusText.className='upload-validation invalid';fallbackInput.value='';return}
    photoData.value=canvas.toDataURL('image/jpeg',.9);video.hidden=true;canvas.hidden=false;fallback.hidden=true;retake.hidden=false;submit.disabled=false;statusText.textContent='✓ Satu wajah terdeteksi. Foto siap diajukan.';statusText.className='upload-validation valid';
});
retake.addEventListener('click',()=>{photoData.value='';canvas.hidden=true;retake.hidden=true;submit.disabled=true;if(fallbackMode){fallbackInput.value='';fallback.hidden=false;statusText.textContent='Tekan “Buka Kamera HP” untuk mengambil ulang.'}else{video.hidden=false;capture.hidden=false;statusText.textContent='Posisikan wajah di dalam bingkai lalu ambil foto.'}statusText.className='upload-validation'});
window.addEventListener('beforeunload',()=>stream?.getTracks().forEach(track=>track.stop()));
startEnrollment();
</script>
@endpush
@endif
@push('scripts')
<script>
document.querySelectorAll('.password-input button').forEach(function (button) {
    button.addEventListener('click', function () {
        const input = button.previousElementSibling;
        const visible = input.type === 'text';
        input.type = visible ? 'password' : 'text';
        button.textContent = visible ? '◎' : '◉';
        button.setAttribute('aria-label', visible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
    });
});
</script>
@endpush

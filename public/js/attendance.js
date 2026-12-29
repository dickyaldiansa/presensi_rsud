(() => {
    const form = document.getElementById('attendance-form');
    if (!form) return;
    const get = id => document.getElementById(id);
    const verifyFace = form.dataset.verifyFace === '1';
    const verifyLocation = form.dataset.verifyGeolocation === '1';
    const shiftLocked = form.dataset.shiftLocked === '1';
    const submit = get('submit-btn');
    const submitLabel = submit.textContent;
    const shift = get('attendance-shift');
    let hasLocation = !verifyLocation, hasPhoto = !verifyFace, submitting = false;

    function ready() {
        submit.disabled = submitting || !hasLocation || !hasPhoto || (!shiftLocked && !shift?.value);
    }
    shift?.addEventListener('change', ready);
    form.addEventListener('submit', event => {
        ready();
        if (submit.disabled || !form.checkValidity()) {
            event.preventDefault();
            return;
        }
        submitting = true;
        ready();
        submit.textContent = 'Mengirim presensi...';
    });
    window.addEventListener('pageshow', () => { submitting = false; submit.textContent = submitLabel; ready(); });

    // Tidak menyentuh kamera, model wajah, atau berkas foto ketika fitur dimatikan.
    if (verifyFace) initFaceVerification();
    if (verifyLocation) initLocation();
    ready();

    async function initFaceVerification() {
        const video = get('camera'), canvas = get('snapshot'), photo = get('photo');
        const capture = get('capture-btn'), fallback = get('attendance-camera-fallback'), input = get('attendance-camera-input');
        let stream, cameraReady = false, modelsReady = false, showingPhoto = false, fallbackMode = false, descriptor;
        const options = () => new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: .55 });
        const captureAvailability = () => { capture.disabled = !(cameraReady && modelsReady); };
        function faceState(ok, title, detail) {
            get('face-title').textContent = title;
            get('face-detail').textContent = detail;
            get('face-state').className = ok ? 'location-ok' : 'location-fail';
            get('face-state').textContent = ok ? '\u2713' : '!';
        }
        function resetPhoto() {
            hasPhoto = false;
            photo.value = '';
            get('face-distance').value = '';
            get('face-score').value = '';
            ready();
        }
        async function models() {
            try {
                await Promise.all([
                    faceapi.nets.tinyFaceDetector.loadFromUri(form.dataset.modelUrl),
                    faceapi.nets.faceLandmark68TinyNet.loadFromUri(form.dataset.modelUrl),
                    faceapi.nets.faceRecognitionNet.loadFromUri(form.dataset.modelUrl),
                ]);
                const reference = await faceapi.fetchImage(form.dataset.referenceUrl);
                const faces = await faceapi.detectAllFaces(reference, options()).withFaceLandmarks(true).withFaceDescriptors();
                if (faces.length !== 1) throw new Error('Foto referensi harus memuat satu wajah yang terlihat jelas.');
                descriptor = faces[0].descriptor;
                modelsReady = true;
                faceState(true, 'Referensi wajah siap', 'Ambil swafoto untuk mencocokkan wajah.');
                captureAvailability();
            } catch (error) {
                faceState(false, 'Referensi wajah belum siap', error.message || 'Muat ulang halaman atau periksa foto profil.');
            }
        }
        async function camera() {
            try {
                if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) throw new Error('Kamera langsung tidak tersedia.');
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 720 }, height: { ideal: 720 } }, audio: false });
                video.srcObject = stream;
                await video.play();
                cameraReady = true;
                captureAvailability();
                get('camera-status').textContent = 'Kamera aktif';
                get('camera-status').className = 'badge present';
            } catch {
                fallbackMode = true;
                fallback.hidden = false;
                capture.hidden = true;
                get('camera-status').textContent = 'Kamera HP';
                get('camera-hint').textContent = 'Tekan Buka Kamera HP di bawah';
            }
        }
        function draw(source, width, height) {
            const size = Math.min(width, height);
            if (!size) throw new Error('Kamera belum siap. Coba kembali.');
            canvas.width = 600;
            canvas.height = 600;
            canvas.getContext('2d').drawImage(source, (width - size) / 2, (height - size) / 2, size, size, 0, 0, 600, 600);
            canvas.hidden = false;
            video.hidden = true;
            showingPhoto = true;
        }
        async function verify() {
            resetPhoto();
            capture.disabled = true;
            capture.textContent = 'Memeriksa wajah...';
            try {
                if (!descriptor) throw new Error('Tunggu hingga referensi wajah siap.');
                const faces = await faceapi.detectAllFaces(canvas, options()).withFaceLandmarks(true).withFaceDescriptors();
                if (faces.length !== 1) throw new Error('Pastikan satu wajah terlihat jelas dan pencahayaan cukup.');
                const distance = faceapi.euclideanDistance(descriptor, faces[0].descriptor);
                if (distance > .52) throw new Error('Wajah tidak cocok. Gunakan wajah pemilik akun.');
                const score = Math.max(0, (1 - distance) * 100);
                photo.value = canvas.toDataURL('image/jpeg', .82);
                get('face-distance').value = distance.toFixed(5);
                get('face-score').value = score.toFixed(2);
                hasPhoto = true;
                faceState(true, 'Wajah berhasil diverifikasi', `Kemiripan ${score.toFixed(1)}% dengan foto referensi.`);
                get('camera-hint').textContent = 'Wajah cocok, foto siap digunakan';
            } catch (error) {
                faceState(false, 'Verifikasi wajah gagal', error.message);
                get('camera-hint').textContent = 'Silakan ambil ulang foto';
            } finally {
                capture.textContent = 'Ambil ulang foto';
                capture.hidden = false;
                capture.disabled = false;
                ready();
            }
        }
        capture.addEventListener('click', async () => {
            if (showingPhoto) {
                resetPhoto();
                canvas.hidden = true;
                showingPhoto = false;
                capture.textContent = 'Ambil foto';
                get('camera-hint').textContent = 'Posisikan wajah di dalam bingkai';
                if (fallbackMode) {
                    input.value = '';
                    fallback.hidden = false;
                    capture.hidden = true;
                } else video.hidden = false;
                return;
            }
            try { draw(video, video.videoWidth, video.videoHeight); await verify(); }
            catch (error) { faceState(false, 'Kamera belum siap', error.message); }
        });
        input.addEventListener('change', async () => {
            const file = input.files[0];
            if (!file) return;
            resetPhoto();
            if (!modelsReady) { faceState(false, 'Model wajah belum siap', 'Tunggu beberapa detik lalu buka kamera kembali.'); input.value = ''; return; }
            const url = URL.createObjectURL(file);
            try {
                const image = new Image();
                await new Promise((resolve, reject) => { image.onload = resolve; image.onerror = () => reject(new Error('Foto tidak dapat dibaca.')); image.src = url; });
                draw(image, image.naturalWidth, image.naturalHeight);
                fallback.hidden = true;
                await verify();
            } catch (error) { faceState(false, 'Foto tidak dapat digunakan', error.message); }
            finally { URL.revokeObjectURL(url); }
        });
        window.addEventListener('pagehide', () => stream?.getTracks().forEach(track => track.stop()));
        await Promise.all([models(), camera()]);
    }

    function initLocation() {
        const maxAccuracy = 150;
        let watch = null, timer = null;
        function state(ok, title, detail) {
            get('location-title').textContent = title;
            get('location-detail').textContent = detail;
            get('location-state').className = ok === null ? 'spinner' : (ok ? 'location-ok' : 'location-fail');
            get('location-state').textContent = ok === null ? '' : (ok ? '\u2713' : '!');
        }
        function stop() {
            if (watch !== null) navigator.geolocation.clearWatch(watch);
            watch = null;
            if (timer !== null) clearTimeout(timer);
            timer = null;
        }
        async function officeNetwork(reason) {
            state(null, 'Memeriksa jaringan kantor...', 'Memeriksa apakah perangkat berada pada jaringan instansi.');
            try {
                const response = await fetch(form.dataset.networkUrl, { headers: { Accept: 'application/json' } });
                const result = await response.json();
                if (!response.ok || !result.allowed) throw new Error(result.message || 'Jaringan tidak diizinkan.');
                get('latitude').value = result.latitude;
                get('longitude').value = result.longitude;
                get('accuracy-input').value = 0;
                get('location-source').value = 'office_network';
                get('accuracy').textContent = 'Jaringan kantor';
                hasLocation = true;
                state(true, 'Jaringan kantor terverifikasi', 'Perangkat terhubung ke jaringan instansi.');
            } catch (error) { hasLocation = false; state(false, 'Lokasi tidak tersedia', reason + ' ' + error.message); }
            ready();
        }
        function unavailable(reason) {
            stop();
            hasLocation = false;
            for (const id of ['latitude', 'longitude', 'accuracy-input']) get(id).value = '';
            ready();
            if (!window.isSecureContext) officeNetwork(reason);
            else state(false, 'Lokasi belum tersedia', reason);
        }
        function search() {
            stop();
            hasLocation = false;
            for (const id of ['latitude', 'longitude', 'accuracy-input']) get(id).value = '';
            get('location-source').value = 'gps';
            get('accuracy').textContent = 'Mencari...';
            ready();
            state(null, 'Mencari lokasi Anda...', 'Aktifkan GPS presisi tinggi dan tunggu beberapa detik.');
            if (!navigator.geolocation) { unavailable('Browser tidak menyediakan akses GPS.'); return; }
            watch = navigator.geolocation.watchPosition(position => {
                const accuracy = Math.ceil(position.coords.accuracy);
                get('accuracy').textContent = `+/-${accuracy} meter`;
                if (accuracy > maxAccuracy) {
                    hasLocation = false;
                    for (const id of ['latitude', 'longitude', 'accuracy-input']) get(id).value = '';
                    state(null, 'Akurasi GPS belum cukup', `Target maksimal ${maxAccuracy} meter. Coba pindah ke area terbuka.`);
                    ready();
                    return;
                }
                if (timer !== null) clearTimeout(timer);
                timer = null;
                const rad = n => n * Math.PI / 180;
                const officeLat = Number(form.dataset.officeLatitude), officeLon = Number(form.dataset.officeLongitude);
                const lat = position.coords.latitude, lon = position.coords.longitude;
                const a = Math.sin(rad(lat - officeLat) / 2) ** 2 + Math.cos(rad(lat)) * Math.cos(rad(officeLat)) * Math.sin(rad(lon - officeLon) / 2) ** 2;
                const distance = Math.round(6371000 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(Math.max(0, 1 - a))));
                if (distance > Number(form.dataset.officeRadius)) {
                    hasLocation = false;
                    for (const id of ['latitude', 'longitude', 'accuracy-input']) get(id).value = '';
                    state(false, 'Anda berada di luar lokasi kerja', `Jarak ${distance} meter. Batas presensi ${form.dataset.officeRadius} meter. Dekati lokasi kerja lalu perbarui GPS.`);
                    ready();
                    return;
                }
                get('latitude').value = position.coords.latitude;
                get('longitude').value = position.coords.longitude;
                get('accuracy-input').value = accuracy;
                hasLocation = true;
                state(true, 'Lokasi ditemukan', `Akurasi ${accuracy} meter. Radius lokasi diperiksa saat presensi dikirim.`);
                ready();
            }, error => unavailable(error.message || 'Izinkan akses lokasi pada browser.'), { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
            timer = setTimeout(() => { if (!hasLocation) unavailable('Belum mendapat lokasi yang cukup akurat.'); }, 25000);
        }
        get('retry-location').addEventListener('click', search);
        window.addEventListener('pagehide', stop);
        search();
    }
})();

(() => {
    const searches = new Map();
    const maxAccuracy = 150;

    window.locateForForm = (button) => {
        const form = button.closest('form');
        if (searches.has(form)) return;
        const status = form.querySelector('.gps-fill-status');
        const show = (message, state = '') => {
            status.textContent = message;
            status.className = `gps-fill-status ${state}`.trim();
        };
        const policy = document.permissionsPolicy || document.featurePolicy;
        if (policy?.allowsFeature && !policy.allowsFeature('geolocation')) {
            show('GPS diblokir oleh kebijakan halaman. Buka alamat aplikasi langsung di tab browser. Jika tetap diblokir, administrator perlu memeriksa Permissions-Policy pada server atau proxy.', 'error');
            return;
        }
        if (!window.isSecureContext) {
            show('Lokasi perangkat memerlukan HTTPS. Buka alamat HTTPS aplikasi, lalu coba lagi.', 'error');
            return;
        }
        if (!navigator.geolocation) {
            show('Browser ini tidak menyediakan akses lokasi. Buka aplikasi melalui Chrome atau Safari.', 'error');
            return;
        }

        let watch = null;
        let timer = null;
        let finished = false;
        let bestAccuracy = Infinity;
        const stop = () => {
            finished = true;
            if (watch !== null) navigator.geolocation.clearWatch(watch);
            if (timer !== null) clearTimeout(timer);
            searches.delete(form);
            button.disabled = false;
        };
        searches.set(form, stop);
        button.disabled = true;
        show('Mencari koordinat. Izinkan akses lokasi dan aktifkan lokasi presisi pada perangkat.');
        timer = setTimeout(() => {
            stop();
            show(Number.isFinite(bestAccuracy)
                ? `Akurasi terbaik masih ±${Math.ceil(bestAccuracy)} meter; diperlukan maksimal ±${maxAccuracy} meter. Pindah ke area terbuka lalu coba lagi, atau isi koordinat pusat secara manual.`
                : 'Lokasi belum ditemukan. Pastikan GPS aktif dan izin lokasi diberikan, lalu coba lagi.', 'error');
        }, 30000);

        try {
            watch = navigator.geolocation.watchPosition((position) => {
                if (finished) return;
                const { latitude, longitude, accuracy } = position.coords;
                if (![latitude, longitude, accuracy].every(Number.isFinite) || accuracy < 0
                    || Math.abs(latitude) > 90 || Math.abs(longitude) > 180) return;
                bestAccuracy = Math.min(bestAccuracy, accuracy);
                if (accuracy > maxAccuracy) {
                    show(`Memperbaiki akurasi GPS: ±${Math.ceil(bestAccuracy)} meter. Target maksimal ±${maxAccuracy} meter; tunggu di area terbuka.`);
                    return;
                }
                form.querySelector('.latitude-input').value = latitude.toFixed(7);
                form.querySelector('.longitude-input').value = longitude.toFixed(7);
                stop();
                show(`Koordinat terisi · akurasi ±${Math.ceil(accuracy)} meter. Tekan Simpan untuk menyimpan lokasi.`, 'success');
            }, (error) => {
                if (finished) return;
                if (error.code === 1) {
                    stop();
                    show('Izin lokasi ditolak. Buka pengaturan izin situs di browser dan izinkan Lokasi. Pastikan izin lokasi browser dan lokasi presisi juga aktif di pengaturan perangkat, lalu coba lagi.', 'error');
                } else {
                    show('GPS belum mendapatkan posisi. Pastikan lokasi perangkat aktif dan tunggu di area terbuka.');
                }
            }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
            if (finished && watch !== null) navigator.geolocation.clearWatch(watch);
        } catch {
            stop();
            show('Akses lokasi gagal. Periksa izin lokasi browser dan perangkat, lalu coba lagi.', 'error');
        }
    };

    window.addEventListener('pagehide', () => {
        for (const stop of searches.values()) stop();
    });
})();

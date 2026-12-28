(() => {
    const panel = document.querySelector('[data-pwa-install]');
    if (!panel) return;

    const button = panel.querySelector('[data-pwa-button]');
    const help = panel.querySelector('[data-pwa-help]');
    const standalone = window.matchMedia('(display-mode: standalone)');
    let installPrompt = null;
    let installed = false;

    const updateVisibility = () => {
        panel.hidden = installed || standalone.matches || navigator.standalone === true;
    };
    const showHelp = (message) => {
        help.textContent = message;
        help.hidden = false;
        button.setAttribute('aria-expanded', 'true');
    };

    updateVisibility();
    standalone.addEventListener('change', updateVisibility);
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        installPrompt = event;
        help.hidden = true;
        button.setAttribute('aria-expanded', 'false');
    });
    window.addEventListener('appinstalled', () => {
        installPrompt = null;
        installed = true;
        updateVisibility();
    });

    button.addEventListener('click', async () => {
        if (installPrompt) {
            const prompt = installPrompt;
            installPrompt = null;
            button.disabled = true;
            try {
                await prompt.prompt();
                const choice = await prompt.userChoice;
                showHelp(choice.outcome === 'accepted'
                    ? 'Instalasi disetujui. Ikuti petunjuk perangkat untuk menyelesaikannya.'
                    : 'Instalasi dibatalkan. Anda tetap dapat masuk melalui browser.');
            } catch {
                showHelp('Instalasi belum tersedia. Buka menu browser dan pilih Instal aplikasi atau Tambahkan ke layar utama.');
            } finally {
                button.disabled = false;
            }
            return;
        }

        if (!window.isSecureContext) {
            showHelp('Untuk menginstal aplikasi, buka situs melalui HTTPS, lalu pilih Instal Aplikasi kembali.');
        } else if (/iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) {
            showHelp('Di Safari, ketuk Bagikan, lalu pilih Tambahkan ke Layar Utama dan ketuk Tambah.');
        } else {
            showHelp('Buka menu browser dan pilih Instal aplikasi atau Tambahkan ke layar utama jika tersedia. Jika aplikasi sudah terpasang, buka dari ikon Presensi di perangkat Anda.');
        }
    });

    if ('serviceWorker' in navigator && window.isSecureContext) {
        const script = document.querySelector('script[src*="pwa-install.js"]');
        const workerUrl = new URL('../sw.js', script.src);
        if (workerUrl.origin === window.location.origin) {
            navigator.serviceWorker.register(workerUrl.href).catch(() => {
                showHelp('Aplikasi belum siap dipasang. Muat ulang halaman atau coba lagi nanti.');
            });
        }
    }
})();

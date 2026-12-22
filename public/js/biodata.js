document.querySelectorAll('.bio-upload-form').forEach(form => {
    const input = form.querySelector('input[type="file"]');
    const name = form.querySelector('[data-bio-file-name]');
    const error = form.querySelector('[data-bio-file-error]');
    input.addEventListener('change', () => {
        const file = input.files[0];
        const message = file && file.size > 10 * 1024 * 1024 ? 'Ukuran berkas maksimal 10 MB.' : '';
        name.textContent = file ? `${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)` : 'Belum ada berkas dipilih';
        input.setCustomValidity(message);
        error.textContent = message;
        error.hidden = !message;
    });
});

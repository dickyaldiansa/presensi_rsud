document.querySelectorAll('.lkh-upload-form').forEach(form => {
    const input = form.querySelector('input[type="file"]');
    const label = form.querySelector('[data-lkh-file-name]');
    const error = form.querySelector('[data-lkh-file-error]');
    input.addEventListener('change', () => {
        const file = input.files[0];
        const tooLarge = file && file.size > 10 * 1024 * 1024;
        const message = tooLarge ? 'Ukuran dokumen maksimal 10 MB. Pilih dokumen yang lebih kecil.' : '';
        label.textContent = file ? `${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)` : 'Belum ada dokumen dipilih';
        input.setCustomValidity(message);
        error.textContent = message;
        error.hidden = !tooLarge;
    });
});

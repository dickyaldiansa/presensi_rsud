document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
        const input = document.getElementById(button.dataset.passwordToggle);
        const visible = input.type === 'text';
        input.type = visible ? 'password' : 'text';
        button.textContent = visible ? '◉' : '◎';
        button.setAttribute('aria-label', visible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
    });
});

document.querySelectorAll('input[type="password"]').forEach(function (input) {
    input.addEventListener('keyup', function (event) {
        const hint = input.closest('label')?.querySelector('[data-caps-lock]');
        if (hint) hint.hidden = !event.getModifierState('CapsLock');
    });
});

document.querySelectorAll('form[data-loading-form]').forEach(function (form) {
    form.addEventListener('submit', function () {
        const button = form.querySelector('button[type="submit"]');
        if (!button) return;
        button.disabled = true;
        button.dataset.originalText = button.textContent;
        button.textContent = button.dataset.loadingText || 'Sedang memproses…';
    });
});

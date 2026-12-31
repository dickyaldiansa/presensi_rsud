(() => {
    const trigger = document.getElementById('employee-more-trigger');
    const menu = document.getElementById('employee-more-menu');
    if (!trigger || !menu) return;

    const mobile = window.matchMedia('(max-width: 900px)');
    const close = () => { if (menu.open) menu.close(); };

    trigger.addEventListener('click', () => {
        if (!mobile.matches || menu.open) return;
        menu.showModal();
        trigger.setAttribute('aria-expanded', 'true');
        document.body.classList.add('employee-mobile-menu-open');
    });
    menu.querySelector('.employee-mobile-menu-close').addEventListener('click', close);
    menu.addEventListener('click', event => {
        if (event.target !== menu) return;
        const rect = menu.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) close();
    });
    menu.addEventListener('close', () => {
        trigger.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('employee-mobile-menu-open');
    });
    menu.querySelectorAll('a').forEach(link => {
        if (link.classList.contains('active')) link.setAttribute('aria-current', 'page');
        link.addEventListener('click', close);
    });
    mobile.addEventListener('change', () => { if (!mobile.matches) close(); });
})();

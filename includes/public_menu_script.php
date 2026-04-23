<script>
(() => {
    const toggle = document.querySelector('.menu-toggle');
    const menu = document.querySelector('.menu');
    const backdrop = document.querySelector('.menu-backdrop');
    const media = window.matchMedia('(max-width: 768px)');

    if (!toggle || !menu || !backdrop) {
        return;
    }

    const closeMenu = () => {
        document.body.classList.remove('public-menu-open');
        toggle.setAttribute('aria-expanded', 'false');
    };

    const openMenu = () => {
        document.body.classList.add('public-menu-open');
        toggle.setAttribute('aria-expanded', 'true');
    };

    toggle.addEventListener('click', () => {
        if (document.body.classList.contains('public-menu-open')) {
            closeMenu();
            return;
        }
        openMenu();
    });

    backdrop.addEventListener('click', closeMenu);
    menu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeMenu();
        }
    });

    media.addEventListener('change', (event) => {
        if (!event.matches) {
            closeMenu();
        }
    });
})();
</script>

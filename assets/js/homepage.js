(() => {
    'use strict';

    const menuButton = document.querySelector('.menu-toggle');
    const navigation = document.querySelector('#primary-navigation');
    const profileMenu = document.querySelector('.profile-menu');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (menuButton && navigation) {
        const closeMenu = () => {
            menuButton.setAttribute('aria-expanded', 'false');
            menuButton.setAttribute('aria-label', 'Open navigation menu');
            navigation.classList.remove('is-open');
            document.body.classList.remove('menu-open');
        };

        menuButton.addEventListener('click', () => {
            const isExpanded = menuButton.getAttribute('aria-expanded') === 'true';
            menuButton.setAttribute('aria-expanded', String(!isExpanded));
            menuButton.setAttribute('aria-label', isExpanded ? 'Open navigation menu' : 'Close navigation menu');
            navigation.classList.toggle('is-open', !isExpanded);
            document.body.classList.toggle('menu-open', !isExpanded);
        });

        navigation.addEventListener('click', (event) => {
            if (event.target.closest('a')) closeMenu();
        });

        document.addEventListener('click', (event) => {
            if (menuButton.getAttribute('aria-expanded') === 'true'
                && !navigation.contains(event.target)
                && !menuButton.contains(event.target)) {
                closeMenu();
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 900) closeMenu();
        }, { passive: true });
    }

    if (profileMenu) {
        document.addEventListener('click', (event) => {
            if (profileMenu.open && !profileMenu.contains(event.target)) profileMenu.open = false;
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && profileMenu.open) {
                profileMenu.open = false;
                profileMenu.querySelector('summary')?.focus();
            }
        });
    }

    const revealItems = document.querySelectorAll('[data-reveal]');
    if (!reduceMotion && 'IntersectionObserver' in window && revealItems.length) {
        document.documentElement.classList.add('js-ready');
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });

        revealItems.forEach((item) => revealObserver.observe(item));
    } else {
        revealItems.forEach((item) => item.classList.add('is-visible'));
    }
})();

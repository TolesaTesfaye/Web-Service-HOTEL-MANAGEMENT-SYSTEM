(() => {
    'use strict';

    const menuButton = document.querySelector('.nav-toggle');
    const navigation = document.querySelector('#customer-navigation');
    const searchForm = document.querySelector('#search');
    const checkIn = document.querySelector('#check-in');
    const checkOut = document.querySelector('#check-out');
    const destination = document.querySelector('#destination');

    const closeMenu = () => {
        if (!menuButton || !navigation) return;
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.setAttribute('aria-label', 'Open navigation menu');
        navigation.classList.remove('is-open');
        document.body.classList.remove('menu-open');
    };

    if (menuButton && navigation) {
        menuButton.addEventListener('click', () => {
            const open = menuButton.getAttribute('aria-expanded') === 'true';
            menuButton.setAttribute('aria-expanded', String(!open));
            menuButton.setAttribute('aria-label', open ? 'Open navigation menu' : 'Close navigation menu');
            navigation.classList.toggle('is-open', !open);
            document.body.classList.toggle('menu-open', !open);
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

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && menuButton.getAttribute('aria-expanded') === 'true') {
                closeMenu();
                menuButton.focus();
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 820) closeMenu();
        }, { passive: true });
    }

    const formatDate = (date) => {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    };

    const updateCheckoutMinimum = () => {
        if (!checkIn || !checkOut || !checkIn.value) return;
        const nextDay = new Date(`${checkIn.value}T12:00:00`);
        nextDay.setDate(nextDay.getDate() + 1);
        checkOut.min = formatDate(nextDay);
        if (checkOut.value && checkOut.value <= checkIn.value) {
            checkOut.setCustomValidity('Check-out must be after check-in.');
        } else {
            checkOut.setCustomValidity('');
        }
    };

    checkIn?.addEventListener('change', updateCheckoutMinimum);
    checkOut?.addEventListener('change', updateCheckoutMinimum);

    searchForm?.addEventListener('submit', (event) => {
        if (checkIn && checkOut && checkIn.value && checkOut.value && checkOut.value <= checkIn.value) {
            checkOut.setCustomValidity('Check-out must be after check-in.');
            event.preventDefault();
            checkOut.reportValidity();
            checkOut.focus();
            return;
        }
        checkOut?.setCustomValidity('');
        if (!searchForm.reportValidity()) event.preventDefault();
    });

    document.querySelectorAll('.destination-chips [data-city]').forEach((chip) => {
        chip.addEventListener('click', () => {
            if (destination) {
                destination.value = chip.dataset.city || '';
                destination.focus({ preventScroll: true });
            }
        });
    });

    const revealItems = document.querySelectorAll('[data-reveal]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reducedMotion && 'IntersectionObserver' in window && revealItems.length) {
        document.documentElement.classList.add('js-ready');
        const observer = new IntersectionObserver((entries, currentObserver) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    currentObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -24px 0px' });
        revealItems.forEach((item) => observer.observe(item));
    } else {
        revealItems.forEach((item) => item.classList.add('is-visible'));
    }
})();

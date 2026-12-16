(() => {
    'use strict';

    const menuToggle = document.querySelector('.account-nav-toggle');
    const menu = document.querySelector('#customer-account-nav');

    const closeMenu = () => {
        if (!menuToggle || !menu) return;
        menuToggle.setAttribute('aria-expanded', 'false');
        menuToggle.setAttribute('aria-label', 'Open navigation menu');
        menu.classList.remove('is-open');
        document.body.classList.remove('account-menu-open');
    };

    if (menuToggle && menu) {
        menuToggle.addEventListener('click', () => {
            const open = menuToggle.getAttribute('aria-expanded') === 'true';
            menuToggle.setAttribute('aria-expanded', String(!open));
            menuToggle.setAttribute('aria-label', open ? 'Open navigation menu' : 'Close navigation menu');
            menu.classList.toggle('is-open', !open);
            document.body.classList.toggle('account-menu-open', !open);
        });

        menu.addEventListener('click', (event) => {
            if (event.target.closest('a')) closeMenu();
        });

        document.addEventListener('click', (event) => {
            if (menuToggle.getAttribute('aria-expanded') === 'true'
                && !menu.contains(event.target)
                && !menuToggle.contains(event.target)) {
                closeMenu();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') {
                closeMenu();
                menuToggle.focus();
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 780) closeMenu();
        }, { passive: true });
    }

    document.querySelectorAll('[data-cancel-booking]').forEach((button) => {
        button.addEventListener('click', () => {
            const destination = button.dataset.cancelBooking;
            if (destination && window.confirm('Are you sure you want to cancel this booking?')) {
                window.location.assign(destination);
            }
        });
    });

    document.querySelectorAll('.account-password-toggle').forEach((toggle) => {
        const input = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!input) return;
        toggle.addEventListener('click', () => {
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(reveal));
            toggle.setAttribute('aria-label', `${reveal ? 'Hide' : 'Show'} ${input.labels?.[0]?.textContent?.trim().toLowerCase() || 'password'}`);
            toggle.closest('.account-password-wrap')?.classList.toggle('is-visible', reveal);
            input.focus();
        });
    });

    const profileForm = document.querySelector('.profile-form');
    if (profileForm) {
        const currentPassword = profileForm.querySelector('[name="current_password"]');
        const newPassword = profileForm.querySelector('[name="new_password"]');
        const confirmPassword = profileForm.querySelector('[name="confirm_password"]');

        profileForm.addEventListener('submit', (event) => {
            if (newPassword?.value) {
                if (currentPassword) {
                    currentPassword.setCustomValidity(currentPassword.value ? '' : 'Enter your current password to set a new one.');
                }
                if (newPassword) {
                    newPassword.setCustomValidity(newPassword.value.length >= 6 ? '' : 'Use at least 6 characters for your new password.');
                }
                if (confirmPassword) {
                    confirmPassword.setCustomValidity(confirmPassword.value === newPassword.value ? '' : 'Your new passwords do not match.');
                }
            } else {
                currentPassword?.setCustomValidity('');
                newPassword?.setCustomValidity('');
                confirmPassword?.setCustomValidity('');
            }

            if (!profileForm.reportValidity()) {
                event.preventDefault();
                profileForm.querySelector(':invalid')?.focus();
            }
        });

        [currentPassword, newPassword, confirmPassword].forEach((input) => {
            input?.addEventListener('input', () => input.setCustomValidity(''));
        });
    }

    const revealItems = document.querySelectorAll('[data-reveal]');
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches
        && 'IntersectionObserver' in window
        && revealItems.length) {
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

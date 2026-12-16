(() => {
    'use strict';

    const menuToggle = document.querySelector('.hotel-nav-toggle');
    const menu = document.querySelector('#hotel-navigation');

    const closeMenu = () => {
        if (!menuToggle || !menu) return;
        menuToggle.setAttribute('aria-expanded', 'false');
        menuToggle.setAttribute('aria-label', 'Open navigation menu');
        menu.classList.remove('is-open');
        document.body.classList.remove('hotel-menu-open');
    };

    if (menuToggle && menu) {
        menuToggle.addEventListener('click', () => {
            const open = menuToggle.getAttribute('aria-expanded') === 'true';
            menuToggle.setAttribute('aria-expanded', String(!open));
            menuToggle.setAttribute('aria-label', open ? 'Open navigation menu' : 'Close navigation menu');
            menu.classList.toggle('is-open', !open);
            document.body.classList.toggle('hotel-menu-open', !open);
        });
        menu.addEventListener('click', (event) => {
            if (event.target.closest('a')) closeMenu();
        });
        document.addEventListener('click', (event) => {
            if (menuToggle.getAttribute('aria-expanded') === 'true'
                && !menu.contains(event.target)
                && !menuToggle.contains(event.target)) closeMenu();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') {
                closeMenu();
                menuToggle.focus();
            }
        });
        window.addEventListener('resize', () => {
            if (window.innerWidth > 800) closeMenu();
        }, { passive: true });
    }

    const tabs = Array.from(document.querySelectorAll('.hotel-tab[role="tab"]'));
    const activateTab = (tab, moveFocus = false) => {
        const panelId = tab.getAttribute('aria-controls');
        tabs.forEach((item) => {
            const active = item === tab;
            item.classList.toggle('is-active', active);
            item.setAttribute('aria-selected', String(active));
            item.tabIndex = active ? 0 : -1;
            const panel = document.getElementById(item.getAttribute('aria-controls'));
            if (panel) {
                panel.hidden = !active;
                panel.classList.toggle('is-active', active);
            }
        });
        if (moveFocus) tab.focus();
        if (panelId && window.history.replaceState) {
            const url = new URL(window.location.href);
            url.hash = panelId === 'panel-about' ? '' : panelId.replace('panel-', '');
            window.history.replaceState(null, '', url);
        }
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activateTab(tab));
        tab.addEventListener('keydown', (event) => {
            let nextIndex = index;
            if (event.key === 'ArrowRight') nextIndex = (index + 1) % tabs.length;
            else if (event.key === 'ArrowLeft') nextIndex = (index - 1 + tabs.length) % tabs.length;
            else if (event.key === 'Home') nextIndex = 0;
            else if (event.key === 'End') nextIndex = tabs.length - 1;
            else return;
            event.preventDefault();
            activateTab(tabs[nextIndex], true);
        });
    });

    const hash = window.location.hash.slice(1);
    const hashTab = tabs.find((tab) => tab.dataset.tab === hash || tab.dataset.tab === `panel-${hash}`);
    if (hashTab) activateTab(hashTab);

    document.querySelectorAll('[data-open-tab]').forEach((link) => {
        link.addEventListener('click', () => {
            const tab = tabs.find((item) => item.dataset.tab === link.dataset.openTab);
            if (tab) activateTab(tab);
        });
    });

    const nearbySearch = document.querySelector('#nearby-search');
    const nearbyItems = Array.from(document.querySelectorAll('[data-nearby-hotel]'));
    const noNearbyResults = document.querySelector('.nearby-no-results');
    nearbySearch?.addEventListener('input', () => {
        const query = nearbySearch.value.trim().toLocaleLowerCase();
        let visibleCount = 0;
        nearbyItems.forEach((item) => {
            const matches = item.textContent.toLocaleLowerCase().includes(query);
            item.hidden = !matches;
            if (matches) visibleCount += 1;
        });
        if (noNearbyResults) noNearbyResults.hidden = visibleCount > 0;
    });

    const stayForm = document.querySelector('#stay-date-form');
    const stayCheckIn = document.querySelector('#stay-check-in');
    const stayCheckOut = document.querySelector('#stay-check-out');
    const formatDate = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    const updateCheckoutMin = () => {
        if (!stayCheckIn?.value || !stayCheckOut) return;
        const nextDay = new Date(`${stayCheckIn.value}T12:00:00`);
        nextDay.setDate(nextDay.getDate() + 1);
        stayCheckOut.min = formatDate(nextDay);
        stayCheckOut.setCustomValidity(stayCheckOut.value && stayCheckOut.value <= stayCheckIn.value
            ? 'Check-out must be after check-in.'
            : '');
    };
    stayCheckIn?.addEventListener('change', updateCheckoutMin);
    stayCheckOut?.addEventListener('change', updateCheckoutMin);
    stayForm?.addEventListener('submit', (event) => {
        if (stayCheckIn?.value && stayCheckOut?.value && stayCheckOut.value <= stayCheckIn.value) {
            event.preventDefault();
            stayCheckOut.setCustomValidity('Check-out must be after check-in.');
            stayCheckOut.reportValidity();
            stayCheckOut.focus();
        } else {
            stayCheckOut?.setCustomValidity('');
            if (!stayForm.reportValidity()) event.preventDefault();
        }
    });
})();

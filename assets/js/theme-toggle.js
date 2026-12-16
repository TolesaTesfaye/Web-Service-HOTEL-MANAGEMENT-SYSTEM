(() => {
    'use strict';

    const storageKey = 'luxestay-theme';
    let theme = 'dark';
    try {
        const savedTheme = window.localStorage.getItem(storageKey);
        if (savedTheme === 'light' || savedTheme === 'dark') theme = savedTheme;
    } catch (_error) {
        // The visual control still works if browser storage is unavailable.
    }

    document.documentElement.dataset.theme = theme;

    const currentScript = document.currentScript;
    if (currentScript && document.head && !document.querySelector('[data-theme-styles]')) {
        const themeStyles = document.createElement('link');
        themeStyles.rel = 'stylesheet';
        themeStyles.href = new URL('../css/theme-toggle.css', currentScript.src).href;
        themeStyles.dataset.themeStyles = 'true';
        document.head.appendChild(themeStyles);
    }

    const button = document.createElement('button');
    button.className = 'theme-toggle';
    button.type = 'button';
    button.setAttribute('aria-pressed', String(theme === 'dark'));
    button.innerHTML = '<svg class="theme-icon theme-icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"/><path d="M16 3v4M14 5h4"/></svg><svg class="theme-icon theme-icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg><span class="theme-toggle-label"></span>';

    const updateButton = () => {
        const isDark = document.documentElement.dataset.theme === 'dark';
        button.setAttribute('aria-pressed', String(isDark));
        button.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
        button.title = isDark ? 'Switch to light mode' : 'Switch to dark mode';
        const visibleLabel = button.querySelector('.theme-toggle-label');
        if (visibleLabel) visibleLabel.textContent = isDark ? 'Dark mode' : 'Light mode';
    };
    updateButton();

    const host = document.querySelector('.topbar-right')
        || document.querySelector('.account-nav')
        || document.querySelector('.hotel-nav')
        || document.querySelector('.api-nav')
        || document.querySelector('.navbar-container')
        || document.querySelector('.navbar')
        || document.querySelector('.form-panel-top')
        || document.querySelector('.header-content');

    if (host) {
        const preferredSibling = host.querySelector('.account-nav-toggle, .hotel-nav-toggle, .nav-toggle, .menu-toggle, .navbar-menu, .nav-panel, .nav-back');
        if (preferredSibling) host.insertBefore(button, preferredSibling);
        else if (host.classList.contains('topbar-right')) host.insertBefore(button, host.firstChild);
        else host.appendChild(button);
    } else if (document.body) {
        button.classList.add('theme-toggle-floating');
        document.body.appendChild(button);
    }

    button.addEventListener('click', () => {
        const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = nextTheme;
        updateButton();
        try {
            window.localStorage.setItem(storageKey, nextTheme);
        } catch (_error) {
            // Theme remains active for the current page if storage is unavailable.
        }
    });
})();

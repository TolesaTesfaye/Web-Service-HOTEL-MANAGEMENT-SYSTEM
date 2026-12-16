(() => {
    'use strict';

    const searchInput = document.querySelector('#user-search');
    const roleFilter = document.querySelector('#role-filter');
    const statusFilter = document.querySelector('#status-filter');
    const clearButton = document.querySelector('#clear-user-filters');
    const rows = Array.from(document.querySelectorAll('.user-row'));
    const countLabel = document.querySelector('#users-visible-count');
    const noResults = document.querySelector('#users-no-results');

    const applyFilters = () => {
        const query = (searchInput?.value || '').trim().toLocaleLowerCase();
        const role = roleFilter?.value || '';
        const status = statusFilter?.value || '';
        let visible = 0;

        rows.forEach((row) => {
            const matches = (row.dataset.searchText || '').includes(query)
                && (!role || row.dataset.userRole === role)
                && (!status || row.dataset.userStatus === status);
            row.hidden = !matches;
            if (matches) visible += 1;
        });

        if (countLabel) {
            countLabel.textContent = `Showing ${visible} of ${rows.length} users`;
        }
        if (noResults) noResults.hidden = visible > 0 || rows.length === 0;
    };

    searchInput?.addEventListener('input', applyFilters);
    roleFilter?.addEventListener('change', applyFilters);
    statusFilter?.addEventListener('change', applyFilters);

    clearButton?.addEventListener('click', () => {
        if (searchInput) searchInput.value = '';
        if (roleFilter) roleFilter.value = '';
        if (statusFilter) statusFilter.value = '';
        applyFilters();
        searchInput?.focus();
    });

    document.querySelectorAll('[data-confirm-delete]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const username = link.dataset.confirmDelete || 'this user';
            if (!window.confirm(`Delete the account for ${username}? This action cannot be undone.`)) {
                event.preventDefault();
            }
        });
    });

    applyFilters();
})();

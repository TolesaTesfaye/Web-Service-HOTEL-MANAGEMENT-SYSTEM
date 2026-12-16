(() => {
    'use strict';

    const searchInput = document.querySelector('#hotel-search');
    const statusFilter = document.querySelector('#hotel-status-filter');
    const clearButton = document.querySelector('#clear-hotel-filters');
    const rows = Array.from(document.querySelectorAll('.hotel-row'));
    const countLabel = document.querySelector('#hotels-visible-count');
    const noResults = document.querySelector('#hotel-no-results');

    const applyFilters = () => {
        const query = (searchInput?.value || '').trim().toLocaleLowerCase();
        const status = statusFilter?.value || '';
        let visible = 0;

        rows.forEach((row) => {
            const matches = (row.dataset.searchText || '').includes(query)
                && (!status || row.dataset.hotelStatus === status);
            row.hidden = !matches;
            if (matches) visible += 1;
        });

        if (countLabel) countLabel.textContent = `Showing ${visible} of ${rows.length} properties`;
        if (noResults) noResults.hidden = visible > 0 || rows.length === 0;
    };

    searchInput?.addEventListener('input', applyFilters);
    statusFilter?.addEventListener('change', applyFilters);
    clearButton?.addEventListener('click', () => {
        if (searchInput) searchInput.value = '';
        if (statusFilter) statusFilter.value = '';
        applyFilters();
        searchInput?.focus();
    });

    applyFilters();
})();

(() => {
    'use strict';

    const searchInput = document.querySelector('#booking-search');
    const statusFilter = document.querySelector('#booking-status-filter');
    const clearButton = document.querySelector('#clear-booking-filters');
    const rows = Array.from(document.querySelectorAll('.booking-row'));
    const countLabel = document.querySelector('#booking-visible-count');
    const noResults = document.querySelector('#booking-no-results');

    const applyFilters = () => {
        const query = (searchInput?.value || '').trim().toLocaleLowerCase();
        const status = statusFilter?.value || '';
        let visible = 0;

        rows.forEach((row) => {
            const matches = (row.dataset.searchText || '').includes(query)
                && (!status || row.dataset.bookingStatus === status);
            row.hidden = !matches;
            if (matches) visible += 1;
        });

        if (countLabel) countLabel.textContent = `Showing ${visible} of ${rows.length} bookings`;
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

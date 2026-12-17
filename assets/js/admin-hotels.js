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

    // Handle manager assignment
    const assignButtons = document.querySelectorAll('.assign-manager-btn');
    assignButtons.forEach((btn) => {
        btn.addEventListener('click', async (e) => {
            const hotelId = btn.dataset.hotelId;
            const managerDropdown = document.querySelector(`select[data-hotel-id="${hotelId}"]`);
            const managerId = managerDropdown?.value || null;
            
            if (!hotelId) return;
            
            btn.disabled = true;
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" class="spinner"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
            
            try {
                const response = await fetch('../api/hotels.php', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        hotel_id: parseInt(hotelId),
                        manager_id: managerId ? parseInt(managerId) : null
                    })
                });
                
                const data = await response.json();
                
                if (response.ok && data.success) {
                    // Update the display name
                    const managerNameSpan = btn.closest('tr').querySelector('.current-manager');
                    const selectedOption = managerDropdown?.querySelector('option:checked');
                    if (managerNameSpan && selectedOption) {
                        managerNameSpan.textContent = selectedOption.textContent === '— Unassigned —' 
                            ? 'Unassigned' 
                            : selectedOption.textContent;
                    }
                    
                    // Show success feedback
                    btn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>';
                    setTimeout(() => {
                        btn.innerHTML = originalHtml;
                        btn.disabled = false;
                    }, 1500);
                } else {
                    throw new Error(data.message || 'Failed to update manager assignment');
                }
            } catch (error) {
                console.error('Error assigning manager:', error);
                btn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2v20M2 12h20"/></svg>';
                setTimeout(() => {
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                }, 2000);
                alert('Failed to assign manager. Please try again.');
            }
        });
    });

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

(() => {
    'use strict';

    const API_BASE = new URL('../api/', window.location.href).href;
    const baseDisplay = document.querySelector('#api-base-display');
    const copyBaseButton = document.querySelector('[data-copy-api]');

    if (baseDisplay) baseDisplay.textContent = API_BASE;

    const localDateValue = (date) => {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    };

    const setDefaultDates = () => {
        const today = new Date();
        const checkInDate = new Date(today);
        checkInDate.setDate(today.getDate() + 7);
        const checkOutDate = new Date(checkInDate);
        checkOutDate.setDate(checkInDate.getDate() + 3);

        const checkIn = localDateValue(checkInDate);
        const checkOut = localDateValue(checkOutDate);
        ['check-in', 'booking-check-in'].forEach((id) => {
            const input = document.getElementById(id);
            if (input) input.value = checkIn;
        });
        ['check-out', 'booking-check-out'].forEach((id) => {
            const input = document.getElementById(id);
            if (input) input.value = checkOut;
        });
    };

    setDefaultDates();

    const formatJson = (data) => {
        try {
            return JSON.stringify(data, null, 2);
        } catch (_error) {
            return String(data);
        }
    };

    function showResponse(elementId, data, success = true, status = null) {
        const slot = document.getElementById(elementId);
        if (!slot) return;

        slot.classList.remove('hidden');
        slot.replaceChildren();

        const container = document.createElement('div');
        container.className = 'response-container';
        const header = document.createElement('div');
        header.className = 'response-header';

        const title = document.createElement('strong');
        title.textContent = 'Response';
        header.appendChild(title);

        const badge = document.createElement('span');
        badge.className = `response-badge ${success ? 'status-success' : 'status-error'}`;
        badge.textContent = status === null
            ? (success ? 'Ready' : 'Request error')
            : `HTTP ${status} · ${success ? 'Success' : 'Error'}`;
        header.appendChild(badge);

        const copyButton = document.createElement('button');
        copyButton.className = 'copy-json';
        copyButton.type = 'button';
        copyButton.textContent = 'Copy JSON';
        copyButton.setAttribute('aria-label', 'Copy response JSON');
        copyButton.addEventListener('click', async () => {
            const json = formatJson(data);
            try {
                await copyText(json);
                copyButton.textContent = 'Copied';
            } catch (_error) {
                copyButton.textContent = 'Copy failed';
            }
        });
        header.appendChild(copyButton);

        const pre = document.createElement('pre');
        pre.textContent = formatJson(data);
        container.append(header, pre);
        slot.appendChild(container);
    }

    function showLoading(elementId) {
        const slot = document.getElementById(elementId);
        if (!slot) return;
        slot.classList.remove('hidden');
        const loading = document.createElement('div');
        loading.className = 'loading-panel';
        loading.setAttribute('role', 'status');
        const spinner = document.createElement('span');
        spinner.className = 'spinner';
        spinner.setAttribute('aria-hidden', 'true');
        const message = document.createElement('span');
        message.textContent = 'Sending request…';
        loading.append(spinner, message);
        slot.replaceChildren(loading);
    }

    async function readJsonResponse(response) {
        const rawBody = await response.text();
        if (!rawBody) return {};
        try {
            return JSON.parse(rawBody);
        } catch (_error) {
            return { error: 'The endpoint returned a non-JSON response.', response: rawBody };
        }
    }

    async function runRequest(elementId, url, options = {}) {
        const slot = document.getElementById(elementId);
        const runButton = slot?.previousElementSibling;
        const originalLabel = runButton?.querySelector('span')?.textContent;
        if (runButton) {
            runButton.disabled = true;
            runButton.classList.add('is-loading');
        }
        showLoading(elementId);

        try {
            const response = await fetch(url, options);
            const data = await readJsonResponse(response);
            const success = response.ok && data?.success !== false;
            showResponse(elementId, data, success, response.status);
        } catch (error) {
            showResponse(elementId, { error: error.message || 'Unable to reach the API.' }, false);
        } finally {
            if (runButton) {
                runButton.disabled = false;
                runButton.classList.remove('is-loading');
                const label = runButton.querySelector('span');
                if (label && originalLabel) label.textContent = originalLabel;
            }
        }
    }

    function showValidationError(elementId, message) {
        showResponse(elementId, { error: message }, false);
    }

    function getPositiveInteger(inputId) {
        const value = Number.parseInt(document.getElementById(inputId)?.value || '', 10);
        return Number.isInteger(value) && value > 0 ? value : null;
    }

    function validStayDates(checkIn, checkOut) {
        return Boolean(checkIn && checkOut && checkOut > checkIn);
    }

    async function testGetAllHotels() {
        await runRequest('hotels-response', `${API_BASE}hotels.php`);
    }

    async function testGetHotelById() {
        const hotelId = getPositiveInteger('hotel-id');
        if (!hotelId) {
            showValidationError('hotel-by-id-response', 'Enter a hotel ID greater than zero.');
            document.getElementById('hotel-id')?.focus();
            return;
        }
        await runRequest('hotel-by-id-response', `${API_BASE}hotels.php?id=${encodeURIComponent(hotelId)}`);
    }

    async function testSearchByCity() {
        const city = document.getElementById('city-search')?.value || '';
        if (!city.trim()) {
            showValidationError('city-search-response', 'Choose a city to search.');
            document.getElementById('city-search')?.focus();
            return;
        }
        await runRequest('city-search-response', `${API_BASE}hotels.php?city=${encodeURIComponent(city)}`);
    }

    async function testCheckAvailability() {
        const hotelIdInput = document.getElementById('avail-hotel-id')?.value.trim() || '';
        const checkIn = document.getElementById('check-in')?.value || '';
        const checkOut = document.getElementById('check-out')?.value || '';
        if (!validStayDates(checkIn, checkOut)) {
            showValidationError('availability-response', 'Choose a check-in and check-out date. Check-out must be after check-in.');
            document.getElementById(!checkIn ? 'check-in' : 'check-out')?.focus();
            return;
        }

        const query = new URLSearchParams({ check_in: checkIn, check_out: checkOut });
        if (hotelIdInput) {
            const hotelId = Number.parseInt(hotelIdInput, 10);
            if (!Number.isInteger(hotelId) || hotelId < 1) {
                showValidationError('availability-response', 'Hotel ID must be a positive number, or left blank.');
                document.getElementById('avail-hotel-id')?.focus();
                return;
            }
            query.set('hotel_id', String(hotelId));
        }
        await runRequest('availability-response', `${API_BASE}availability.php?${query.toString()}`);
    }

    async function testCreateBooking() {
        const customerName = document.getElementById('customer-name').value.trim();
        const customerEmail = document.getElementById('customer-email').value.trim();
        const customerPhone = document.getElementById('customer-phone').value.trim();
        const roomId = getPositiveInteger('booking-room-id');
        const checkIn = document.getElementById('booking-check-in').value;
        const checkOut = document.getElementById('booking-check-out').value;
        const guests = getPositiveInteger('num-guests');
        const responseId = 'booking-response';

        if (!customerName || !customerEmail || !roomId || !guests || !validStayDates(checkIn, checkOut)) {
            let message = 'Complete the required customer, room, guest and date fields. Check-out must be after check-in.';
            if (!customerName) document.getElementById('customer-name').focus();
            else if (!customerEmail || !document.getElementById('customer-email').checkValidity()) {
                document.getElementById('customer-email').focus();
                message = 'Enter a valid customer email address.';
            } else if (!roomId) document.getElementById('booking-room-id').focus();
            else if (!guests) document.getElementById('num-guests').focus();
            else if (!checkIn || !checkOut || !validStayDates(checkIn, checkOut)) {
                document.getElementById(!checkIn ? 'booking-check-in' : 'booking-check-out').focus();
            }
            showValidationError(responseId, message);
            return;
        }

        const confirmed = window.confirm('This sends a POST request and may create a real reservation in the connected database. Continue?');
        if (!confirmed) return;

        const bookingData = {
            customer_name: customerName,
            customer_email: customerEmail,
            customer_phone: customerPhone,
            room_id: roomId,
            check_in_date: checkIn,
            check_out_date: checkOut,
            num_guests: guests,
            special_requests: document.getElementById('special-requests').value.trim()
        };

        await runRequest(`${responseId}`, `${API_BASE}bookings.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(bookingData)
        });
    }

    async function testGetBooking() {
        const bookingId = getPositiveInteger('get-booking-id');
        if (!bookingId) {
            showValidationError('get-booking-response', 'Enter a booking ID greater than zero.');
            document.getElementById('get-booking-id')?.focus();
            return;
        }
        await runRequest('get-booking-response', `${API_BASE}bookings.php?id=${encodeURIComponent(bookingId)}`);
    }

    async function testGetRoomsByHotel() {
        const hotelId = getPositiveInteger('rooms-hotel-id');
        if (!hotelId) {
            showValidationError('rooms-response', 'Enter a hotel ID greater than zero.');
            document.getElementById('rooms-hotel-id')?.focus();
            return;
        }
        await runRequest('rooms-response', `${API_BASE}rooms.php?hotel_id=${encodeURIComponent(hotelId)}`);
    }

    async function copyText(text) {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(text);
            return;
        }
        const temporaryInput = document.createElement('textarea');
        temporaryInput.value = text;
        temporaryInput.setAttribute('readonly', '');
        temporaryInput.style.position = 'fixed';
        temporaryInput.style.opacity = '0';
        document.body.appendChild(temporaryInput);
        temporaryInput.select();
        const copied = document.execCommand('copy');
        temporaryInput.remove();
        if (!copied) throw new Error('Clipboard access is unavailable.');
    }

    copyBaseButton?.addEventListener('click', async () => {
        const label = copyBaseButton.querySelector('span');
        try {
            await copyText(API_BASE);
            if (label) label.textContent = 'Copied';
        } catch (_error) {
            if (label) label.textContent = 'Copy unavailable';
        }
        window.setTimeout(() => {
            if (label) label.textContent = 'Copy base URL';
        }, 1800);
    });

    // Keep these functions global because endpoint cards invoke them from buttons.
    Object.assign(window, {
        testGetAllHotels,
        testGetHotelById,
        testSearchByCity,
        testCheckAvailability,
        testCreateBooking,
        testGetBooking,
        testGetRoomsByHotel,
        loadAllHotels: testGetAllHotels
    });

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
        }, { threshold: 0.12, rootMargin: '0px 0px -24px 0px' });
        revealItems.forEach((item) => observer.observe(item));
    } else {
        revealItems.forEach((item) => item.classList.add('is-visible'));
    }
})();

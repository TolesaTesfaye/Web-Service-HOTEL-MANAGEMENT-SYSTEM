<?php
/**
 * LUXESTAY Bookings Management
 * Administration view of reservation records across the platform.
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('admin');

$currentUser = getCurrentUser();
$db = new Database();
$conn = $db->getConnection();

$pageTitle = 'Bookings';
$pageDescription = 'Review reservation records across HMS';
$additionalCSS = [
    '../assets/css/admin-dashboard.css',
    '../assets/css/admin-bookings.css',
];
$additionalJS = ['../assets/js/admin-bookings.js'];

$flash = getFlashMessage();
$flashMessage = (string) ($flash['message'] ?? '');
$flashType = ($flash['type'] ?? '') === 'success' ? 'success' : 'error';

$stmt = $conn->query("SELECT b.booking_id, b.customer_id, b.room_id, b.check_in_date,
                      b.check_out_date, b.num_guests, b.total_price, b.booking_status,
                      b.booking_date, b.special_requests,
                      u.full_name as customer_name, u.email as customer_email,
                      r.room_number, rt.type_name,
                      h.hotel_id, h.hotel_name, h.city, h.country, h.status as hotel_status
                      FROM bookings b
                      LEFT JOIN users u ON b.customer_id = u.user_id
                      LEFT JOIN rooms r ON b.room_id = r.room_id
                      LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
                      LEFT JOIN hotels h ON r.hotel_id = h.hotel_id
                      ORDER BY b.booking_date DESC, b.booking_id DESC");
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$bookingStats = [
    'total' => count($bookings),
    'pending' => 0,
    'confirmed' => 0,
    'completed' => 0,
    'cancelled' => 0,
];
$bookingStatuses = [];
foreach ($bookings as $bookingRecord) {
    $status = strtolower($bookingRecord['booking_status'] ?? 'unknown');
    $bookingStatuses[$status] = ($bookingStatuses[$status] ?? 0) + 1;
    if (isset($bookingStats[$status])) $bookingStats[$status]++;
}
ksort($bookingStatuses);

// Include the shared admin shell and page-specific styles.
include_once '../components/layout/admin-header.php';
include_once '../components/layout/admin-sidebar.php';
include_once '../components/layout/admin-topbar.php';
?>

<main class="main-content admin-dashboard admin-bookings" id="main-content">
    <section class="bookings-page-heading" aria-labelledby="bookings-title">
        <div>
            <span class="dashboard-eyebrow"><i></i> ADMINISTRATION / RESERVATIONS</span>
            <h1 id="bookings-title">Bookings<span>.</span></h1>
            <p>Review reservation activity and stay details across the HMS platform.</p>
        </div>
        <div class="bookings-heading-note"><span class="bookings-note-icon"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><span><strong><?php echo number_format($bookingStats['total']); ?> reservations</strong><small>all booking records</small></span></div>
    </section>

    <?php if ($flashMessage !== ''): ?>
        <div class="bookings-alert bookings-alert-<?php echo htmlspecialchars($flashType, ENT_QUOTES, 'UTF-8'); ?>" role="<?php echo $flashType === 'error' ? 'alert' : 'status'; ?>" aria-live="polite"><span class="bookings-alert-icon" aria-hidden="true"><?php echo $flashType === 'success' ? '✓' : '!'; ?></span><span><?php echo htmlspecialchars($flashMessage, ENT_QUOTES, 'UTF-8'); ?></span></div>
    <?php endif; ?>

    <section class="bookings-metrics" aria-label="Reservation status totals">
        <article class="kpi-card kpi-blue"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><span class="kpi-tag">TOTAL</span></div><div class="kpi-value"><?php echo number_format($bookingStats['total']); ?></div><div class="kpi-label">Total bookings</div><div class="kpi-foot"><span class="kpi-dot"></span>All statuses</div></article>
        <article class="kpi-card kpi-orange"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><span class="kpi-tag">PENDING</span></div><div class="kpi-value"><?php echo number_format($bookingStats['pending']); ?></div><div class="kpi-label">Pending</div><div class="kpi-foot"><span class="kpi-dot"></span>Awaiting review</div></article>
        <article class="kpi-card kpi-green"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></span><span class="kpi-tag">CONFIRMED</span></div><div class="kpi-value"><?php echo number_format($bookingStats['confirmed']); ?></div><div class="kpi-label">Confirmed</div><div class="kpi-foot"><span class="kpi-dot"></span>Confirmed reservations</div></article>
        <article class="kpi-card kpi-violet"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M12 3 20 7v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4Z"/><path d="m9 12 2 2 4-4"/></svg></span><span class="kpi-tag">COMPLETED</span></div><div class="kpi-value"><?php echo number_format($bookingStats['completed']); ?></div><div class="kpi-label">Completed</div><div class="kpi-foot"><span class="kpi-dot"></span>Completed stays</div></article>
        <article class="kpi-card kpi-red"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/></svg></span><span class="kpi-tag">CANCELLED</span></div><div class="kpi-value"><?php echo number_format($bookingStats['cancelled']); ?></div><div class="kpi-label">Cancelled</div><div class="kpi-foot"><span class="kpi-dot"></span>Cancelled reservations</div></article>
    </section>

    <section class="booking-directory" aria-labelledby="booking-directory-title">
        <div class="booking-directory-heading"><div><span class="panel-kicker">RESERVATION DIRECTORY</span><h2 id="booking-directory-title">All bookings</h2><p>Search by booking number, guest or property; narrow by reservation status.</p></div><span class="booking-directory-count"><strong><?php echo number_format(count($bookings)); ?></strong> records</span></div>
        <div class="booking-filters" role="search" aria-label="Filter bookings">
            <label class="booking-search-field"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg><span class="visually-hidden">Search bookings</span><input id="booking-search" type="search" placeholder="Search guest, hotel or booking number" autocomplete="off"></label>
            <label class="visually-hidden" for="booking-status-filter">Filter by booking status</label><select class="booking-filter-select" id="booking-status-filter"><option value="">All statuses</option><?php foreach ($bookingStatuses as $statusName => $statusCount): ?><option value="<?php echo htmlspecialchars($statusName, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(ucfirst($statusName), ENT_QUOTES, 'UTF-8'); ?> (<?php echo number_format($statusCount); ?>)</option><?php endforeach; ?></select>
            <button type="button" class="booking-filter-clear" id="clear-booking-filters">Clear filters</button>
        </div>

        <div class="booking-table-wrap">
            <table class="admin-booking-table">
                <thead><tr><th scope="col">Reservation</th><th scope="col">Guest</th><th scope="col">Property / room</th><th scope="col">Stay dates</th><th scope="col">Guests</th><th scope="col">Amount</th><th scope="col">Status</th><th scope="col">Property</th></tr></thead>
                <tbody id="booking-table-body">
                    <?php foreach ($bookings as $bookingRecord): ?>
                        <?php
                        $recordId = (int) $bookingRecord['booking_id'];
                        $recordStatus = strtolower($bookingRecord['booking_status'] ?? 'unknown');
                        $safeStatus = in_array($recordStatus, ['pending', 'confirmed', 'completed', 'cancelled'], true) ? $recordStatus : 'other';
                        $searchText = strtolower(implode(' ', [
                            (string) $recordId,
                            $bookingRecord['customer_name'] ?? '',
                            $bookingRecord['customer_email'] ?? '',
                            $bookingRecord['hotel_name'] ?? '',
                            $bookingRecord['city'] ?? '',
                            $bookingRecord['room_number'] ?? '',
                        ]));
                        $checkInTimestamp = !empty($bookingRecord['check_in_date']) ? strtotime($bookingRecord['check_in_date']) : false;
                        $checkOutTimestamp = !empty($bookingRecord['check_out_date']) ? strtotime($bookingRecord['check_out_date']) : false;
                        $hotelId = (int) ($bookingRecord['hotel_id'] ?? 0);
                        ?>
                        <tr class="booking-row" data-search-text="<?php echo htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8'); ?>" data-booking-status="<?php echo htmlspecialchars($recordStatus, ENT_QUOTES, 'UTF-8'); ?>">
                            <td><span class="booking-number-cell">#<?php echo str_pad((string) $recordId, 5, '0', STR_PAD_LEFT); ?></span><small class="booking-created-cell"><?php echo !empty($bookingRecord['booking_date']) ? htmlspecialchars(formatDate($bookingRecord['booking_date'], 'M d, Y'), ENT_QUOTES, 'UTF-8') : '—'; ?></small></td>
                            <td><span class="booking-primary-cell"><?php echo htmlspecialchars($bookingRecord['customer_name'] ?? 'Guest', ENT_QUOTES, 'UTF-8'); ?></span><small class="booking-secondary-cell"><?php echo htmlspecialchars($bookingRecord['customer_email'] ?? 'No email listed', ENT_QUOTES, 'UTF-8'); ?></small></td>
                            <td><span class="booking-primary-cell"><?php echo htmlspecialchars($bookingRecord['hotel_name'] ?? 'Hotel unavailable', ENT_QUOTES, 'UTF-8'); ?></span><small class="booking-secondary-cell"><?php echo htmlspecialchars($bookingRecord['type_name'] ?? 'Room', ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars((string) ($bookingRecord['room_number'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></small></td>
                            <td><span class="booking-date-range"><?php echo $checkInTimestamp ? date('M j', $checkInTimestamp) : '—'; ?> <i>→</i> <?php echo $checkOutTimestamp ? date('M j, Y', $checkOutTimestamp) : '—'; ?></span></td>
                            <td class="booking-guest-count"><?php echo number_format((int) ($bookingRecord['num_guests'] ?? 0)); ?></td>
                            <td class="booking-amount-cell"><?php echo htmlspecialchars(formatCurrency((float) ($bookingRecord['total_price'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="admin-booking-status status-<?php echo htmlspecialchars($safeStatus, ENT_QUOTES, 'UTF-8'); ?>"><i></i><?php echo htmlspecialchars(ucfirst($recordStatus), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td><?php if ($hotelId > 0 && ($bookingRecord['hotel_status'] ?? '') === 'active'): ?><a href="../customer/hotel-details.php?id=<?php echo $hotelId; ?>" class="booking-property-link" target="_blank" rel="noopener noreferrer" aria-label="Open <?php echo htmlspecialchars($bookingRecord['hotel_name'] ?? 'hotel', ENT_QUOTES, 'UTF-8'); ?>">Open <span aria-hidden="true">↗</span></a><?php else: ?><span class="booking-no-property">—</span><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="booking-no-results" id="booking-no-results" hidden><span>⌕</span><strong>No bookings match these filters</strong><p>Try a different search or status.</p></div>
            <?php if (count($bookings) === 0): ?>
                <div class="booking-empty-state"><span class="booking-empty-icon"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><strong>No booking records yet</strong><p>Reservations will appear here when guests make a booking.</p></div>
            <?php endif; ?>
        </div>
        <div class="booking-table-footer"><span id="booking-visible-count" aria-live="polite">Showing <?php echo number_format(count($bookings)); ?> bookings</span><span>Records are ordered by booking date, newest first.</span></div>
    </section>
</main>

<?php include_once '../components/layout/admin-footer.php'; ?>

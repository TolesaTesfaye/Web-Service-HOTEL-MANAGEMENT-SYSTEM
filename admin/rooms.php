<?php
/**
 * LUXESTAY Admin Room Inventory
 * Cross-property overview of rooms and their current status.
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('admin');

$currentUser = getCurrentUser();
$db = new Database();
$conn = $db->getConnection();

$pageTitle = 'Rooms';
$pageDescription = 'Review room inventory across all hotels';
$additionalCSS = [
    '../assets/css/admin-dashboard.css',
    '../assets/css/admin-rooms.css',
];
$additionalJS = ['../assets/js/admin-rooms.js'];

$stmt = $conn->query("SELECT r.room_id, r.hotel_id, r.room_number, r.floor_number,
                      r.price_per_night, r.status, r.description, r.created_at,
                      rt.type_name, rt.max_occupancy,
                      h.hotel_name, h.city, h.country, h.status as hotel_status
                      FROM rooms r
                      JOIN room_types rt ON r.room_type_id = rt.room_type_id
                      JOIN hotels h ON r.hotel_id = h.hotel_id
                      ORDER BY h.hotel_name ASC, r.floor_number ASC, r.room_number ASC");
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

$roomStats = [
    'total' => count($rooms),
    'available' => 0,
    'occupied' => 0,
    'reserved' => 0,
    'maintenance' => 0,
];
$roomStatuses = [];
foreach ($rooms as $roomRecord) {
    $roomStatus = strtolower($roomRecord['status'] ?? 'unknown');
    $roomStatuses[$roomStatus] = ($roomStatuses[$roomStatus] ?? 0) + 1;
    if (isset($roomStats[$roomStatus])) $roomStats[$roomStatus]++;
}
ksort($roomStatuses);

$flash = getFlashMessage();
$flashMessage = (string) ($flash['message'] ?? '');
$flashType = ($flash['type'] ?? '') === 'success' ? 'success' : 'error';

include_once '../components/layout/admin-header.php';
include_once '../components/layout/admin-sidebar.php';
include_once '../components/layout/admin-topbar.php';
?>

<main class="main-content admin-dashboard admin-rooms" id="main-content">
    <section class="rooms-page-heading" aria-labelledby="rooms-title">
        <div>
            <span class="dashboard-eyebrow"><i></i> ADMINISTRATION / ROOM INVENTORY</span>
            <h1 id="rooms-title">Rooms<span>.</span></h1>
            <p>Review room inventory and current status across every property.</p>
        </div>
        <div class="rooms-heading-note"><span class="rooms-note-icon"><svg viewBox="0 0 24 24"><path d="M3 20v-8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v8M2 20h20M5 10V7a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3M12 10V7a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3"/></svg></span><span><strong><?php echo number_format($roomStats['total']); ?> rooms</strong><small>across all registered hotels</small></span></div>
    </section>

    <?php if ($flashMessage !== ''): ?>
        <div class="rooms-alert rooms-alert-<?php echo htmlspecialchars($flashType, ENT_QUOTES, 'UTF-8'); ?>" role="<?php echo $flashType === 'error' ? 'alert' : 'status'; ?>" aria-live="polite"><span class="rooms-alert-icon" aria-hidden="true"><?php echo $flashType === 'success' ? '✓' : '!'; ?></span><span><?php echo htmlspecialchars($flashMessage, ENT_QUOTES, 'UTF-8'); ?></span></div>
    <?php endif; ?>

    <section class="rooms-metrics" aria-label="Room inventory totals">
        <article class="kpi-card kpi-blue"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M3 20v-8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v8M2 20h20M5 10V7a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3M12 10V7a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3"/></svg></span><span class="kpi-tag">TOTAL</span></div><div class="kpi-value"><?php echo number_format($roomStats['total']); ?></div><div class="kpi-label">Total rooms</div><div class="kpi-foot"><span class="kpi-dot"></span>All property inventory</div></article>
        <article class="kpi-card kpi-green"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></span><span class="kpi-tag">VACANT</span></div><div class="kpi-value"><?php echo number_format($roomStats['available']); ?></div><div class="kpi-label">Available</div><div class="kpi-foot"><span class="kpi-dot"></span>Current room status</div></article>
        <article class="kpi-card kpi-violet"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M3 20v-8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v8M2 20h20M5 10V7a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3"/><path d="M14 5h4v5"/></svg></span><span class="kpi-tag">IN USE</span></div><div class="kpi-value"><?php echo number_format($roomStats['occupied']); ?></div><div class="kpi-label">Occupied</div><div class="kpi-foot"><span class="kpi-dot"></span>Currently in use</div></article>
        <article class="kpi-card kpi-gold"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h3"/></svg></span><span class="kpi-tag">RESERVED</span></div><div class="kpi-value"><?php echo number_format($roomStats['reserved']); ?></div><div class="kpi-label">Reserved</div><div class="kpi-foot"><span class="kpi-dot"></span>Marked as reserved</div></article>
        <article class="kpi-card kpi-red"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M12 3 2.8 20h18.4L12 3Z"/><path d="M12 9v5M12 17h.01"/></svg></span><span class="kpi-tag">OFFLINE</span></div><div class="kpi-value"><?php echo number_format($roomStats['maintenance']); ?></div><div class="kpi-label">Maintenance</div><div class="kpi-foot"><span class="kpi-dot"></span>Unavailable rooms</div></article>
    </section>

    <section class="rooms-directory" aria-labelledby="rooms-directory-heading">
        <div class="rooms-directory-heading"><div><span class="panel-kicker">CROSS-PROPERTY DIRECTORY</span><h2 id="rooms-directory-heading">Room inventory</h2><p>Search room, type or hotel; filter by current room status.</p></div><span class="room-total-pill"><strong><?php echo number_format(count($rooms)); ?></strong> rooms</span></div>
        <div class="rooms-filters" role="search" aria-label="Filter rooms">
            <label class="rooms-search-field"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg><span class="visually-hidden">Search rooms</span><input id="room-search" type="search" placeholder="Search room, hotel or room type" autocomplete="off"></label>
            <label class="visually-hidden" for="room-status-filter">Filter by room status</label><select class="room-filter-select" id="room-status-filter"><option value="">All statuses</option><?php foreach ($roomStatuses as $statusName => $statusCount): ?><option value="<?php echo htmlspecialchars($statusName, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(ucfirst($statusName), ENT_QUOTES, 'UTF-8'); ?> (<?php echo number_format($statusCount); ?>)</option><?php endforeach; ?></select>
            <button type="button" class="room-filter-clear" id="clear-room-filters">Clear filters</button>
        </div>

        <div class="rooms-table-wrap">
            <table class="rooms-table">
                <thead><tr><th scope="col">Room</th><th scope="col">Property</th><th scope="col">Capacity</th><th scope="col">Floor</th><th scope="col">Rate / night</th><th scope="col">Status</th><th scope="col">Property link</th></tr></thead>
                <tbody id="rooms-table-body">
                    <?php foreach ($rooms as $roomRecord): ?>
                        <?php
                        $roomId = (int) $roomRecord['room_id'];
                        $roomHotelId = (int) $roomRecord['hotel_id'];
                        $roomStatus = strtolower($roomRecord['status'] ?? 'unknown');
                        $safeRoomStatus = in_array($roomStatus, ['available', 'occupied', 'reserved', 'maintenance'], true) ? $roomStatus : 'other';
                        $roomSearchText = strtolower(implode(' ', [
                            $roomRecord['room_number'] ?? '',
                            $roomRecord['type_name'] ?? '',
                            $roomRecord['hotel_name'] ?? '',
                            $roomRecord['city'] ?? '',
                            $roomRecord['country'] ?? '',
                        ]));
                        $hotelIsActive = ($roomRecord['hotel_status'] ?? '') === 'active';
                        ?>
                        <tr class="room-row" data-search-text="<?php echo htmlspecialchars($roomSearchText, ENT_QUOTES, 'UTF-8'); ?>" data-room-status="<?php echo htmlspecialchars($roomStatus, ENT_QUOTES, 'UTF-8'); ?>">
                            <td><div class="room-identity"><span class="room-number-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 20v-8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v8M2 20h20M5 10V7a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3"/></svg></span><span><strong>Room <?php echo htmlspecialchars((string) $roomRecord['room_number'], ENT_QUOTES, 'UTF-8'); ?></strong><small>Room ID <?php echo $roomId; ?></small></span></div></td>
                            <td><div class="room-property"><strong><?php echo htmlspecialchars($roomRecord['hotel_name'], ENT_QUOTES, 'UTF-8'); ?></strong><small><?php echo htmlspecialchars(implode(', ', array_filter([$roomRecord['city'] ?? '', $roomRecord['country'] ?? ''])), ENT_QUOTES, 'UTF-8'); ?></small></div></td>
                            <td><span class="room-capacity"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M22 11h-6"/></svg><?php echo number_format((int) $roomRecord['max_occupancy']); ?> guests</span></td>
                            <td class="room-floor"><?php echo ($roomRecord['floor_number'] ?? '') !== '' ? htmlspecialchars((string) $roomRecord['floor_number'], ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                            <td class="room-price"><?php echo htmlspecialchars(formatCurrency((float) $roomRecord['price_per_night']), ENT_QUOTES, 'UTF-8'); ?><small>/ night</small></td>
                            <td><span class="room-status-badge room-status-<?php echo htmlspecialchars($safeRoomStatus, ENT_QUOTES, 'UTF-8'); ?>"><i></i><?php echo htmlspecialchars(ucfirst($roomStatus), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td><?php if ($hotelIsActive): ?><a href="../customer/hotel-details.php?id=<?php echo $roomHotelId; ?>#rooms" class="room-property-link" target="_blank" rel="noopener noreferrer">View property <span aria-hidden="true">↗</span></a><?php else: ?><a href="hotels.php" class="room-property-link room-property-link-muted">Hotel directory <span aria-hidden="true">↗</span></a><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="rooms-no-results" id="rooms-no-results" hidden><span>⌕</span><strong>No rooms match these filters</strong><p>Try a different search or status.</p></div>
            <?php if (count($rooms) === 0): ?>
                <div class="rooms-empty-state"><span class="rooms-empty-icon"><svg viewBox="0 0 24 24"><path d="M3 20v-8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v8M2 20h20"/></svg></span><strong>No rooms have been added</strong><p>Room inventory will appear here when rooms are registered under a hotel.</p><a href="hotels.php">View hotel portfolio <span aria-hidden="true">→</span></a></div>
            <?php endif; ?>
        </div>
        <div class="rooms-table-footer"><span id="rooms-visible-count" aria-live="polite">Showing <?php echo number_format(count($rooms)); ?> rooms</span><span>Room availability reflects the status currently stored for each room.</span></div>
    </section>
</main>

<?php include_once '../components/layout/admin-footer.php'; ?>

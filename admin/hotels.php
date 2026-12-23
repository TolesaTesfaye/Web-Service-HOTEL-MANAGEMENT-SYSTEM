<?php
/**
 * LUXESTAY Hotel Management
 * Administration view of registered hotels and current room inventory.
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('admin');

$currentUser = getCurrentUser();
$db = new Database();
$conn = $db->getConnection();

$pageTitle = 'Hotels';
$pageDescription = 'Review registered hotels and room inventory';
$additionalCSS = [
    '../assets/css/admin-dashboard.css',
    '../assets/css/admin-hotels.css',
];
$additionalJS = ['../assets/js/admin-hotels.js'];

$flash = getFlashMessage();
$flashMessage = (string) ($flash['message'] ?? '');
$flashType = ($flash['type'] ?? '') === 'success' ? 'success' : 'error';

// Get list of all managers for the assignment dropdown
$managerStmt = $conn->query("SELECT user_id, full_name, username FROM users WHERE role = 'manager' ORDER BY full_name ASC");
$managers = $managerStmt->fetchAll(PDO::FETCH_ASSOC);

// Include every hotel status for administrative visibility, with actual room counts.
$stmt = $conn->query("SELECT h.hotel_id, h.hotel_name, h.address, h.city, h.country,
                      h.email, h.phone, h.star_rating, h.manager_id, h.status, h.created_at,
                      u.full_name as manager_name,
                      (SELECT COUNT(*) FROM rooms r WHERE r.hotel_id = h.hotel_id) as total_rooms,
                      (SELECT COUNT(*) FROM rooms r WHERE r.hotel_id = h.hotel_id AND r.status = 'available') as available_rooms
                      FROM hotels h
                      LEFT JOIN users u ON h.manager_id = u.user_id
                      ORDER BY CASE WHEN h.status = 'active' THEN 0 ELSE 1 END, h.hotel_name ASC");
$hotels = $stmt->fetchAll(PDO::FETCH_ASSOC);

$hotelStats = [
    'total' => count($hotels),
    'active' => 0,
    'inactive' => 0,
    'rooms' => 0,
    'available_rooms' => 0,
];
foreach ($hotels as $hotelRecord) {
    $status = strtolower($hotelRecord['status'] ?? '');
    if ($status === 'active') $hotelStats['active']++;
    if ($status === 'inactive') $hotelStats['inactive']++;
    $hotelStats['rooms'] += (int) ($hotelRecord['total_rooms'] ?? 0);
    $hotelStats['available_rooms'] += (int) ($hotelRecord['available_rooms'] ?? 0);
}

// Include the shared admin shell and page-specific styles.
include_once '../components/layout/admin-header.php';
include_once '../components/layout/admin-sidebar.php';
include_once '../components/layout/admin-topbar.php';
?>

<main class="main-content admin-dashboard admin-hotels" id="main-content">
    <section class="hotels-page-heading" aria-labelledby="hotels-title">
        <div>
            <span class="dashboard-eyebrow"><i></i> ADMINISTRATION / PROPERTY PORTFOLIO</span>
            <h1 id="hotels-title">Hotel management<span>.</span></h1>
            <p>Review registered properties and their current room inventory.</p>
        </div>
        <div class="hotels-heading-note"><span class="hotels-note-icon"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7"/></svg></span><span><strong><?php echo number_format($hotelStats['total']); ?> properties</strong><small>in the hotel portfolio</small></span></div>
    </section>

    <?php if ($flashMessage !== ''): ?>
        <div class="hotels-alert hotels-alert-<?php echo htmlspecialchars($flashType, ENT_QUOTES, 'UTF-8'); ?>" role="<?php echo $flashType === 'error' ? 'alert' : 'status'; ?>" aria-live="polite"><span class="hotels-alert-icon" aria-hidden="true"><?php echo $flashType === 'success' ? '✓' : '!'; ?></span><span><?php echo htmlspecialchars($flashMessage, ENT_QUOTES, 'UTF-8'); ?></span></div>
    <?php endif; ?>

    <section class="hotels-metrics" aria-label="Hotel and room totals">
        <article class="kpi-card kpi-blue"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7"/></svg></span><span class="kpi-tag">PROPERTIES</span></div><div class="kpi-value"><?php echo number_format($hotelStats['total']); ?></div><div class="kpi-label">Total properties</div><div class="kpi-foot"><span class="kpi-dot"></span>All recorded hotels</div></article>
        <article class="kpi-card kpi-green"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></span><span class="kpi-tag">ACTIVE</span></div><div class="kpi-value"><?php echo number_format($hotelStats['active']); ?></div><div class="kpi-label">Active hotels</div><div class="kpi-foot"><span class="kpi-dot"></span>Currently listed</div></article>
        <article class="kpi-card kpi-gold"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M3 20V9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v11M2 20h20M6 7V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2"/></svg></span><span class="kpi-tag">ROOMS</span></div><div class="kpi-value"><?php echo number_format($hotelStats['rooms']); ?></div><div class="kpi-label">Total rooms</div><div class="kpi-foot"><span class="kpi-dot"></span>Across all properties</div></article>
        <article class="kpi-card kpi-cyan"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M3 20V9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v11M2 20h20M7 12h10M7 16h10"/></svg></span><span class="kpi-tag">VACANT</span></div><div class="kpi-value"><?php echo number_format($hotelStats['available_rooms']); ?></div><div class="kpi-label">Available rooms</div><div class="kpi-foot"><span class="kpi-dot"></span>Current room status</div></article>
    </section>

    <section class="hotel-directory" aria-labelledby="hotel-directory-heading">
        <div class="hotel-directory-heading"><div><span class="panel-kicker">PROPERTY DIRECTORY</span><h2 id="hotel-directory-heading">Registered hotels</h2><p>Search by hotel, city or manager; filter by listing status.</p></div><span class="directory-count"><strong><?php echo number_format($hotelStats['total']); ?></strong> total</span></div>

        <div class="hotel-filters" role="search" aria-label="Filter properties">
            <label class="hotel-search-field"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg><span class="visually-hidden">Search hotels</span><input id="hotel-search" type="search" placeholder="Search hotel, city or manager" autocomplete="off"></label>
            <label class="visually-hidden" for="hotel-status-filter">Filter hotel listing status</label>
            <select id="hotel-status-filter" class="hotel-status-filter"><option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option></select>
            <button type="button" class="hotel-filter-clear" id="clear-hotel-filters">Clear filters</button>
        </div>

        <div class="hotel-table-wrap">
            <table class="hotel-table">
                <thead><tr><th scope="col">Property</th><th scope="col">Location</th><th scope="col">Manager</th><th scope="col">Assign Manager</th><th scope="col">Rooms</th><th scope="col">Rating</th><th scope="col">Status</th><th scope="col">Added</th><th scope="col">Preview</th></tr></thead>
                <tbody id="hotel-table-body">
                    <?php foreach ($hotels as $hotelIndex => $hotelRecord): ?>
                        <?php
                        $recordId = (int) $hotelRecord['hotel_id'];
                        $recordStatus = strtolower($hotelRecord['status'] ?? '');
                        $safeStatus = in_array($recordStatus, ['active', 'inactive'], true) ? $recordStatus : 'other';
                        $rating = max(0, min(5, (int) ($hotelRecord['star_rating'] ?? 0)));
                        $searchText = strtolower(implode(' ', [
                            $hotelRecord['hotel_name'] ?? '',
                            $hotelRecord['city'] ?? '',
                            $hotelRecord['country'] ?? '',
                            $hotelRecord['manager_name'] ?? '',
                        ]));
                        ?>
                        <tr class="hotel-row" data-search-text="<?php echo htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8'); ?>" data-hotel-status="<?php echo htmlspecialchars($recordStatus, ENT_QUOTES, 'UTF-8'); ?>" data-hotel-id="<?php echo $recordId; ?>">
                            <td><div class="hotel-property-cell"><span class="property-avatar property-avatar-<?php echo $hotelIndex % 5; ?>" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7M8 10h.01M12 10h.01M16 10h.01"/></svg></span><span><strong><?php echo htmlspecialchars($hotelRecord['hotel_name'] ?? 'Unnamed property', ENT_QUOTES, 'UTF-8'); ?></strong><small>Hotel #<?php echo $recordId; ?></small></span></div></td>
                            <td><div class="hotel-location-cell"><strong><?php echo htmlspecialchars($hotelRecord['city'] ?? 'Location not set', ENT_QUOTES, 'UTF-8'); ?></strong><small><?php echo htmlspecialchars($hotelRecord['country'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small></div></td>
                            <td><span class="current-manager"><?php echo htmlspecialchars($hotelRecord['manager_name'] ?? 'Unassigned', ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td>
                                <div class="manager-assignment-cell">
                                    <select class="manager-dropdown" data-hotel-id="<?php echo $recordId; ?>" aria-label="Assign manager to <?php echo htmlspecialchars($hotelRecord['hotel_name'] ?? 'hotel', ENT_QUOTES, 'UTF-8'); ?>">
                                        <option value="">— Unassigned —</option>
                                        <?php foreach ($managers as $manager): ?>
                                            <option value="<?php echo (int) $manager['user_id']; ?>" <?php echo ((int) ($hotelRecord['manager_id'] ?? 0) === (int) $manager['user_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($manager['full_name'] . ' (' . $manager['username'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="assign-manager-btn" data-hotel-id="<?php echo $recordId; ?>" title="Save manager assignment"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg></button>
                                </div>
                            </td>
                            <td><div class="hotel-room-count"><strong><?php echo number_format((int) ($hotelRecord['total_rooms'] ?? 0)); ?></strong><small><?php echo number_format((int) ($hotelRecord['available_rooms'] ?? 0)); ?> available</small></div></td>
                            <td><?php if ($rating > 0): ?><span class="hotel-rating" aria-label="<?php echo $rating; ?> out of 5 stars"><span aria-hidden="true"><?php echo str_repeat('★', $rating); ?></span><small><?php echo $rating; ?>/5</small></span><?php else: ?><span class="rating-unset">Not rated</span><?php endif; ?></td>
                            <td><span class="hotel-status status-<?php echo htmlspecialchars($safeStatus, ENT_QUOTES, 'UTF-8'); ?>"><i></i><?php echo htmlspecialchars(ucfirst($recordStatus !== '' ? $recordStatus : 'Unknown'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="hotel-added-date"><?php echo !empty($hotelRecord['created_at']) ? htmlspecialchars(formatDate($hotelRecord['created_at'], 'M d, Y'), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                            <td><?php if ($safeStatus === 'active'): ?><a class="hotel-preview-link" href="../customer/hotel-details.php?id=<?php echo $recordId; ?>" target="_blank" rel="noopener noreferrer" aria-label="Preview <?php echo htmlspecialchars($hotelRecord['hotel_name'] ?? 'hotel', ENT_QUOTES, 'UTF-8'); ?>">Preview <span aria-hidden="true">↗</span></a><?php else: ?><span class="hotel-unlisted" title="Inactive properties are not shown on the public hotel page">Unlisted</span><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="hotel-no-results" id="hotel-no-results" hidden><span>⌕</span><strong>No properties match these filters</strong><p>Try a different search or status.</p></div>
            <?php if (count($hotels) === 0): ?>
                <div class="hotel-empty-state"><span class="hotel-empty-icon"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7"/></svg></span><strong>No hotels are registered yet</strong><p>When properties are added, their status and inventory will be listed here.</p></div>
            <?php endif; ?>
        </div>
        <div class="hotel-table-footer"><span id="hotels-visible-count" aria-live="polite">Showing <?php echo number_format(count($hotels)); ?> properties</span><span>Room totals reflect the current room status.</span></div>
    </section>
</main>

<?php include_once '../components/layout/admin-footer.php'; ?>

<?php
/**
 * LUXESTAY Manager Dashboard
 * Hotel-scoped operations overview using live room and reservation data.
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('manager');

$pageTitle = 'Dashboard';
$pageDescription = 'Hotel operations overview';
$customCSS = ['../assets/css/manager-dashboard.css'];

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Get all hotels assigned to this manager
$managerHotels = getManagerHotels($currentUser['user_id']);
$noHotels = empty($managerHotels);

// Handle hotel selection from query parameter
if (isset($_GET['hotel_id']) && is_numeric($_GET['hotel_id'])) {
    setManagerCurrentHotel($currentUser['user_id'], (int) $_GET['hotel_id']);
}

// Get current hotel (selected or first assigned)
$hotel = getManagerCurrentHotel($currentUser['user_id']);
$noHotel = !$hotel;

$stats = [];
$recentBookings = [];
$upcomingBookings = [];
$roomsByStatus = [];
$bookingsByStatus = [];
$managerActivity = [];
$revenueSeries = [];
$sevenDayRevenue = 0;
$maxDailyRevenue = 0;
$bookingDonutStyle = 'conic-gradient(#24364D 0% 100%)';
$bookingStatusTotal = 0;

if (!$noHotel) {
    $hotelId = (int) $hotel['hotel_id'];

    $stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM rooms WHERE hotel_id = ? GROUP BY status");
    $stmt->execute([$hotelId]);
    $roomsByStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stats['total_rooms'] = 0;
    $stats['available_rooms'] = 0;
    $stats['occupied_rooms'] = 0;
    $stats['reserved_rooms'] = 0;
    $stats['maintenance_rooms'] = 0;
    foreach ($roomsByStatus as $roomStatus) {
        $statusKey = strtolower($roomStatus['status'] ?? '');
        $statusCount = (int) $roomStatus['count'];
        $stats['total_rooms'] += $statusCount;
        if (array_key_exists($statusKey . '_rooms', $stats)) {
            $stats[$statusKey . '_rooms'] = $statusCount;
        }
    }

    $stmt = $conn->prepare("SELECT b.booking_status, COUNT(*) as count
                            FROM bookings b
                            JOIN rooms r ON b.room_id = r.room_id
                            WHERE r.hotel_id = ?
                            GROUP BY b.booking_status");
    $stmt->execute([$hotelId]);
    $bookingsByStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $statusTotals = [];
    foreach ($bookingsByStatus as $statusRow) {
        $statusTotals[strtolower($statusRow['booking_status'] ?? 'unknown')] = (int) $statusRow['count'];
    }
    $stats['total_bookings'] = array_sum($statusTotals);
    $stats['pending_bookings'] = $statusTotals['pending'] ?? 0;
    $stats['confirmed_bookings'] = $statusTotals['confirmed'] ?? 0;
    $stats['completed_bookings'] = $statusTotals['completed'] ?? 0;
    $stats['cancelled_bookings'] = $statusTotals['cancelled'] ?? 0;
    $stats['active_bookings'] = $stats['pending_bookings'] + $stats['confirmed_bookings'];
    $bookingStatusTotal = (int) $stats['total_bookings'];

    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings b
                            JOIN rooms r ON b.room_id = r.room_id
                            WHERE r.hotel_id = ? AND b.booking_status = 'confirmed'
                            AND DATE(b.check_in_date) = CURDATE()");
    $stmt->execute([$hotelId]);
    $stats['todays_checkins'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings b
                            JOIN rooms r ON b.room_id = r.room_id
                            WHERE r.hotel_id = ? AND b.booking_status = 'confirmed'
                            AND DATE(b.check_out_date) = CURDATE()");
    $stmt->execute([$hotelId]);
    $stats['todays_checkouts'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    $stmt = $conn->prepare("SELECT COALESCE(SUM(b.total_price), 0) as revenue
                            FROM bookings b
                            JOIN rooms r ON b.room_id = r.room_id
                            WHERE r.hotel_id = ?
                            AND b.booking_status IN ('confirmed', 'completed')
                            AND MONTH(b.booking_date) = MONTH(CURDATE())
                            AND YEAR(b.booking_date) = YEAR(CURDATE())");
    $stmt->execute([$hotelId]);
    $stats['monthly_revenue'] = (float) $stmt->fetch(PDO::FETCH_ASSOC)['revenue'];

    $stats['occupancy_rate'] = $stats['total_rooms'] > 0
        ? round(($stats['occupied_rooms'] / $stats['total_rooms']) * 100, 1)
        : 0;

    $stmt = $conn->prepare("SELECT b.*, u.full_name as customer_name, u.email as customer_email,
                            r.room_number, rt.type_name
                            FROM bookings b
                            LEFT JOIN users u ON b.customer_id = u.user_id
                            JOIN rooms r ON b.room_id = r.room_id
                            JOIN room_types rt ON r.room_type_id = rt.room_type_id
                            WHERE r.hotel_id = ?
                            ORDER BY b.booking_date DESC
                            LIMIT 8");
    $stmt->execute([$hotelId]);
    $recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT b.booking_id, b.check_in_date, b.check_out_date, b.num_guests,
                            b.booking_status, u.full_name as customer_name, r.room_number, rt.type_name
                            FROM bookings b
                            LEFT JOIN users u ON b.customer_id = u.user_id
                            JOIN rooms r ON b.room_id = r.room_id
                            JOIN room_types rt ON r.room_type_id = rt.room_type_id
                            WHERE r.hotel_id = ?
                            AND b.booking_status IN ('pending', 'confirmed')
                            AND b.check_in_date >= CURDATE()
                            ORDER BY b.check_in_date ASC
                            LIMIT 5");
    $stmt->execute([$hotelId]);
    $upcomingBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Revenue by booking date for the last seven days; missing dates remain zero.
    $stmt = $conn->prepare("SELECT DATE(b.booking_date) as day,
                            COALESCE(SUM(CASE WHEN b.booking_status IN ('confirmed', 'completed') THEN b.total_price ELSE 0 END), 0) as revenue
                            FROM bookings b
                            JOIN rooms r ON b.room_id = r.room_id
                            WHERE r.hotel_id = ? AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                            GROUP BY DATE(b.booking_date)
                            ORDER BY day ASC");
    $stmt->execute([$hotelId]);
    $revenueByDate = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $revenueRow) {
        $revenueByDate[$revenueRow['day']] = (float) $revenueRow['revenue'];
    }
    $today = new DateTimeImmutable('today');
    for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
        $day = $today->modify('-' . $daysAgo . ' days');
        $dateKey = $day->format('Y-m-d');
        $revenueSeries[] = [
            'date_label' => $day->format('M j'),
            'day_label' => $day->format('D'),
            'revenue' => $revenueByDate[$dateKey] ?? 0,
        ];
    }
    $sevenDayRevenue = array_sum(array_column($revenueSeries, 'revenue'));
    $maxDailyRevenue = max(array_column($revenueSeries, 'revenue') ?: [0]);

    $stmt = $conn->prepare("SELECT action, description, created_at
                            FROM activity_logs
                            WHERE user_id = ?
                            ORDER BY created_at DESC
                            LIMIT 5");
    $stmt->execute([$currentUser['user_id']]);
    $managerActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$statusColors = [
    'confirmed' => '#10B981',
    'pending' => '#F59E0B',
    'completed' => '#2684FF',
    'cancelled' => '#EF4444',
];
$donutSegments = [];
$donutOffset = 0;
foreach ($bookingsByStatus as $statusRow) {
    $statusKey = strtolower($statusRow['booking_status'] ?? 'unknown');
    $statusCount = (int) $statusRow['count'];
    if ($statusCount < 1 || $bookingStatusTotal < 1) continue;
    $segmentEnd = $donutOffset + ($statusCount / $bookingStatusTotal * 100);
    $color = $statusColors[$statusKey] ?? '#64748B';
    $donutSegments[] = $color . ' ' . number_format($donutOffset, 2, '.', '') . '% ' . number_format($segmentEnd, 2, '.', '') . '%';
    $donutOffset = $segmentEnd;
}
if ($donutSegments) {
    $bookingDonutStyle = 'conic-gradient(' . implode(', ', $donutSegments) . ')';
}

// Include the shared manager shell and page-specific dashboard styles.
include_once '../components/layout/manager-header.php';
include_once '../components/layout/manager-sidebar.php';
include_once '../components/layout/manager-topbar.php';
?>

<main class="main-content admin-dashboard manager-dashboard" id="main-content">
    <?php if ($noHotel): ?>
        <section class="manager-no-hotel"><span class="manager-empty-icon"><svg viewBox="0 0 24 24"><path d="M12 3 2.8 20h18.4L12 3Z"/><path d="M12 9v5M12 17h.01"/></svg></span><span class="dashboard-eyebrow"><i></i> HOTEL ASSIGNMENT</span><h1>No hotel assigned yet.</h1><p>Your manager account isn’t linked to a property. Please ask an administrator to assign a hotel to your account.</p><a href="../auth/logout.php" class="manager-dashboard-link">Sign out <span aria-hidden="true">↗</span></a></section>
    <?php else: ?>
        <section class="manager-welcome" aria-labelledby="manager-dashboard-heading">
            <div><span class="dashboard-eyebrow"><i></i> MANAGER / OPERATIONS</span><h1 id="manager-dashboard-heading">Welcome back, <?php echo htmlspecialchars($currentUser['full_name'] ?? 'Manager', ENT_QUOTES, 'UTF-8'); ?><span>.</span></h1><p>Your operations overview for <strong><?php echo htmlspecialchars($hotel['hotel_name'], ENT_QUOTES, 'UTF-8'); ?></strong>.</p></div>
            <div class="manager-welcome-actions"><span class="manager-date"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg><?php echo date('l, F j, Y'); ?></span><button type="button" class="manager-refresh" onclick="window.location.reload()"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.6 9a7 7 0 0 1 11.6-2L20 12M4 12l2.8 5a7 7 0 0 0 11.6-2"/></svg>Refresh</button></div>
        </section>

        <?php if (count($managerHotels) > 1): ?>
            <!-- Hotel Selector for Multiple Hotels -->
            <section class="manager-hotel-selector" role="region" aria-label="Hotel selection">
                <label for="hotel-selector">Switch hotel:</label>
                <select id="hotel-selector" onchange="if(this.value) window.location.href = '?hotel_id=' + this.value">
                    <?php foreach ($managerHotels as $h): ?>
                        <option value="<?php echo (int) $h['hotel_id']; ?>" <?php echo ((int) $h['hotel_id'] === (int) $hotel['hotel_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($h['hotel_name'] . ' (' . $h['city'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="manager-hotel-selector-info">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm0-14c-3.31 0-6 2.69-6 6s2.69 6 6 6 6-2.69 6-6-2.69-6-6-6z"/></svg>
                    <span><?php echo count($managerHotels); ?> properties assigned</span>
                </div>
            </section>
        <?php endif; ?>

        <section class="manager-hotel-banner" aria-label="Managed property summary"><span class="manager-hotel-icon"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7M8 10h.01M12 10h.01M16 10h.01"/></svg></span><span class="manager-hotel-copy"><small>MANAGED PROPERTY</small><strong><?php echo htmlspecialchars($hotel['hotel_name'], ENT_QUOTES, 'UTF-8'); ?></strong><span><?php echo htmlspecialchars(implode(', ', array_filter([$hotel['city'] ?? '', $hotel['country'] ?? ''])), ENT_QUOTES, 'UTF-8'); ?></span></span><span class="hotel-listing-status listing-<?php echo htmlspecialchars(strtolower($hotel['status'] ?? 'unknown'), ENT_QUOTES, 'UTF-8'); ?>"><i></i><?php echo htmlspecialchars(ucfirst($hotel['status'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8'); ?></span><a href="hotel-info.php" class="manager-hotel-link">Hotel information <span aria-hidden="true">↗</span></a></section>

        <section class="manager-kpi-grid" aria-label="Hotel operations statistics">
            <article class="manager-kpi kpi-blue"><span class="manager-kpi-icon"><svg viewBox="0 0 24 24"><path d="M3 20V9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v11M2 20h20M6 7V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2"/></svg></span><span class="manager-kpi-tag">INVENTORY</span><strong><?php echo number_format((int) $stats['total_rooms']); ?></strong><span class="manager-kpi-label">Total rooms</span><small>Across your property</small></article>
            <article class="manager-kpi kpi-green"><span class="manager-kpi-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></span><span class="manager-kpi-tag">READY TO BOOK</span><strong><?php echo number_format((int) $stats['available_rooms']); ?></strong><span class="manager-kpi-label">Available rooms</span><small>Current room status</small></article>
            <article class="manager-kpi kpi-violet"><span class="manager-kpi-icon"><svg viewBox="0 0 24 24"><path d="M3 20v-8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v8M2 20h20M5 10V7a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3"/></svg></span><span class="manager-kpi-tag">IN USE</span><strong><?php echo number_format((int) $stats['occupied_rooms']); ?></strong><span class="manager-kpi-label">Occupied rooms</span><small><?php echo htmlspecialchars(number_format((float) $stats['occupancy_rate'], 1), ENT_QUOTES, 'UTF-8'); ?>% room occupancy</small></article>
            <article class="manager-kpi kpi-amber"><span class="manager-kpi-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><span class="manager-kpi-tag">NEEDS REVIEW</span><strong><?php echo number_format((int) $stats['pending_bookings']); ?></strong><span class="manager-kpi-label">Pending bookings</span><small>Awaiting confirmation</small></article>
            <article class="manager-kpi kpi-cyan"><span class="manager-kpi-icon"><svg viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg></span><span class="manager-kpi-tag">TODAY</span><strong><?php echo number_format((int) $stats['todays_checkins']); ?></strong><span class="manager-kpi-label">Check-ins</span><small>Confirmed arrivals today</small></article>
            <article class="manager-kpi kpi-gold"><span class="manager-kpi-icon"><svg viewBox="0 0 24 24"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span><span class="manager-kpi-tag">THIS MONTH</span><strong class="manager-kpi-currency">ETB <?php echo number_format((float) $stats['monthly_revenue'], 0); ?></strong><span class="manager-kpi-label">Booking value</span><small>Confirmed and completed</small></article>
        </section>

        <section class="manager-analytics-grid" aria-label="Hotel booking and room analytics">
            <article class="manager-panel manager-revenue-panel"><div class="manager-panel-heading"><div><span class="manager-panel-kicker">BOOKING VALUE</span><h2>Last 7 days</h2><p>Confirmed and completed bookings by booking date</p></div><span class="manager-period">7 DAYS</span></div><div class="manager-chart-summary"><strong>ETB <?php echo number_format((float) $sevenDayRevenue, 2); ?></strong><span>in the displayed period</span></div>
                <?php if ($maxDailyRevenue > 0): ?>
                    <div class="manager-revenue-chart" role="img" aria-label="Confirmed and completed booking value over the last seven days"><div class="manager-axis-labels" aria-hidden="true"><span>ETB <?php echo number_format($maxDailyRevenue, 0); ?></span><span>ETB <?php echo number_format($maxDailyRevenue / 2, 0); ?></span><span>ETB 0</span></div><div class="manager-chart-plot"><div class="manager-chart-guides" aria-hidden="true"><i></i><i></i><i></i></div><div class="manager-chart-bars"><?php foreach ($revenueSeries as $dayData): ?><?php $barHeight = $maxDailyRevenue > 0 ? round(($dayData['revenue'] / $maxDailyRevenue) * 100, 1) : 0; ?><div class="manager-chart-column" title="<?php echo htmlspecialchars($dayData['date_label'] . ': ETB ' . number_format($dayData['revenue'], 2), ENT_QUOTES, 'UTF-8'); ?>"><span><?php echo $dayData['revenue'] > 0 ? number_format($dayData['revenue'], 0) : ''; ?></span><div class="manager-bar-track"><i style="height: <?php echo $barHeight; ?>%"></i></div><small><?php echo htmlspecialchars($dayData['day_label'], ENT_QUOTES, 'UTF-8'); ?></small></div><?php endforeach; ?></div></div></div>
                    <ul class="manager-visually-hidden"><?php foreach ($revenueSeries as $dayData): ?><li><?php echo htmlspecialchars($dayData['date_label'], ENT_QUOTES, 'UTF-8'); ?>: ETB <?php echo number_format($dayData['revenue'], 2); ?></li><?php endforeach; ?></ul>
                <?php else: ?><div class="manager-chart-empty"><span>↗</span><strong>No booking value in this period</strong><small>New confirmed bookings will appear here.</small></div><?php endif; ?>
            </article>

            <article class="manager-panel manager-status-panel"><div class="manager-panel-heading"><div><span class="manager-panel-kicker">RESERVATIONS</span><h2>Booking status</h2><p><?php echo number_format($stats['total_bookings']); ?> bookings for this property</p></div><a class="manager-panel-link" href="bookings.php" aria-label="View all hotel bookings">↗</a></div>
                <?php if ($bookingStatusTotal > 0): ?><div class="manager-status-content"><div class="manager-donut" style="--manager-donut: <?php echo htmlspecialchars($bookingDonutStyle, ENT_QUOTES, 'UTF-8'); ?>" role="img" aria-label="Bookings by status"><div><strong><?php echo number_format($bookingStatusTotal); ?></strong><span>bookings</span></div></div><ul class="manager-status-legend"><?php foreach ($bookingsByStatus as $statusRow): ?><?php $statusKey = strtolower($statusRow['booking_status'] ?? 'unknown'); $statusColor = $statusColors[$statusKey] ?? '#64748B'; ?><li><i style="--legend-color: <?php echo htmlspecialchars($statusColor, ENT_QUOTES, 'UTF-8'); ?>"></i><span><?php echo htmlspecialchars(ucfirst($statusKey), ENT_QUOTES, 'UTF-8'); ?></span><strong><?php echo number_format((int) $statusRow['count']); ?></strong></li><?php endforeach; ?></ul></div><?php else: ?><div class="manager-chart-empty manager-chart-empty-small"><span>◌</span><strong>No reservation data yet</strong><small>Bookings will be summarized here.</small></div><?php endif; ?>
            </article>

            <article class="manager-panel manager-operations-panel"><div class="manager-panel-heading"><div><span class="manager-panel-kicker">TODAY AT YOUR PROPERTY</span><h2>Operations</h2><p>Current room and arrival activity</p></div><span class="manager-current-badge"><i></i> CURRENT</span></div><a class="manager-operation-row" href="bookings.php"><span class="operation-icon operation-blue"><svg viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg></span><span><strong>Arrivals today</strong><small>Confirmed check-ins</small></span><b><?php echo number_format((int) $stats['todays_checkins']); ?></b></a><a class="manager-operation-row" href="bookings.php"><span class="operation-icon operation-gold"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg></span><span><strong>Departures today</strong><small>Confirmed check-outs</small></span><b><?php echo number_format((int) $stats['todays_checkouts']); ?></b></a><a class="manager-operation-row" href="rooms.php"><span class="operation-icon operation-red"><svg viewBox="0 0 24 24"><path d="M12 3 2.8 20h18.4L12 3Z"/><path d="M12 9v5M12 17h.01"/></svg></span><span><strong>Rooms in maintenance</strong><small>Not available to book</small></span><b><?php echo number_format((int) $stats['maintenance_rooms']); ?></b></a><a href="bookings.php" class="manager-panel-footer-link">Open bookings <span aria-hidden="true">→</span></a></article>
        </section>

        <section class="manager-details-grid" aria-label="Room inventory and recent reservations">
            <article class="manager-panel manager-room-status-panel"><div class="manager-panel-heading"><div><span class="manager-panel-kicker">ROOM INVENTORY</span><h2>Room status</h2><p><?php echo number_format((int) $stats['total_rooms']); ?> rooms at <?php echo htmlspecialchars($hotel['hotel_name'], ENT_QUOTES, 'UTF-8'); ?></p></div><a class="manager-panel-link" href="rooms.php" aria-label="Manage rooms">↗</a></div>
                <?php if ((int) $stats['total_rooms'] > 0): ?><div class="manager-room-status-list"><?php foreach ($roomsByStatus as $roomStatus): ?><?php $roomStatusKey = strtolower($roomStatus['status'] ?? 'unknown'); $roomStatusCount = (int) $roomStatus['count']; $roomPercent = round(($roomStatusCount / $stats['total_rooms']) * 100, 1); $roomStatusColor = ['available'=>'#2684FF','occupied'=>'#10B981','reserved'=>'#C9A45C','maintenance'=>'#EF4444'][$roomStatusKey] ?? '#64748B'; ?><div class="manager-room-status"><div><i style="--room-color: <?php echo htmlspecialchars($roomStatusColor, ENT_QUOTES, 'UTF-8'); ?>"></i><span><?php echo htmlspecialchars(ucfirst($roomStatusKey), ENT_QUOTES, 'UTF-8'); ?></span><strong><?php echo number_format($roomStatusCount); ?></strong></div><div class="manager-room-track"><span style="width: <?php echo min(100, max(0, $roomPercent)); ?>%; --room-color: <?php echo htmlspecialchars($roomStatusColor, ENT_QUOTES, 'UTF-8'); ?>"></span></div></div><?php endforeach; ?></div><a class="manager-panel-footer-link" href="rooms.php">Manage room inventory <span aria-hidden="true">→</span></a><?php else: ?><div class="manager-chart-empty manager-chart-empty-small"><strong>No rooms listed yet</strong><small>Room inventory will appear here once it’s added.</small><a href="rooms.php">Open rooms <span aria-hidden="true">→</span></a></div><?php endif; ?>
            </article>

            <article class="manager-panel manager-upcoming-panel"><div class="manager-panel-heading"><div><span class="manager-panel-kicker">UP NEXT</span><h2>Upcoming arrivals</h2><p>Pending and confirmed reservations</p></div><a class="manager-panel-link" href="bookings.php" aria-label="View upcoming bookings">↗</a></div>
                <?php if (count($upcomingBookings) > 0): ?><div class="manager-upcoming-list"><?php foreach ($upcomingBookings as $upcoming): ?><?php $arrivalTs = strtotime($upcoming['check_in_date']); $arrivalStatus = strtolower($upcoming['booking_status'] ?? 'pending'); ?><div class="manager-upcoming-item"><span class="arrival-date"><strong><?php echo date('d', $arrivalTs); ?></strong><small><?php echo strtoupper(date('M', $arrivalTs)); ?></small></span><span class="arrival-guest"><strong><?php echo htmlspecialchars($upcoming['customer_name'] ?? 'Guest', ENT_QUOTES, 'UTF-8'); ?></strong><small><?php echo htmlspecialchars($upcoming['type_name'] ?? 'Room', ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars((string) ($upcoming['room_number'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?> · <?php echo number_format((int) ($upcoming['num_guests'] ?? 1)); ?> guests</small></span><span class="arrival-status arrival-<?php echo in_array($arrivalStatus,['pending','confirmed'],true) ? htmlspecialchars($arrivalStatus, ENT_QUOTES, 'UTF-8') : 'pending'; ?>"><?php echo htmlspecialchars(ucfirst($arrivalStatus), ENT_QUOTES, 'UTF-8'); ?></span></div><?php endforeach; ?></div><a class="manager-panel-footer-link" href="bookings.php">View all reservations <span aria-hidden="true">→</span></a><?php else: ?><div class="manager-chart-empty manager-chart-empty-small"><span>◷</span><strong>No upcoming arrivals</strong><small>Future reservations will appear here.</small></div><?php endif; ?>
            </article>
        </section>

        <section class="manager-bottom-grid" aria-label="Recent bookings and manager activity">
            <article class="manager-panel manager-recent-panel"><div class="manager-panel-heading"><div><span class="manager-panel-kicker">LATEST GUEST ACTIVITY</span><h2>Recent bookings</h2><p>Most recently created reservations at this property</p></div><a class="manager-panel-action" href="bookings.php">View all <span aria-hidden="true">↗</span></a></div>
                <?php if (count($recentBookings) > 0): ?><div class="manager-table-wrap"><table class="manager-table"><thead><tr><th>Booking</th><th>Guest</th><th>Room</th><th>Check-in</th><th>Amount</th><th>Status</th></tr></thead><tbody><?php foreach (array_slice($recentBookings, 0, 6) as $booking): ?><?php $bookingStatus = strtolower($booking['booking_status'] ?? 'unknown'); $bookingClass = in_array($bookingStatus,['confirmed','pending','completed','cancelled'],true) ? $bookingStatus : 'other'; ?><tr><td class="manager-booking-id">#<?php echo str_pad((string) (int) $booking['booking_id'],5,'0',STR_PAD_LEFT); ?></td><td><strong class="manager-guest-name"><?php echo htmlspecialchars($booking['customer_name'] ?? 'Guest', ENT_QUOTES, 'UTF-8'); ?></strong><small class="manager-guest-email"><?php echo htmlspecialchars($booking['customer_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small></td><td><strong class="manager-guest-name">Room <?php echo htmlspecialchars((string) ($booking['room_number'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></strong><small class="manager-guest-email"><?php echo htmlspecialchars($booking['type_name'] ?? 'Room', ENT_QUOTES, 'UTF-8'); ?></small></td><td><?php echo htmlspecialchars(date('M j, Y', strtotime($booking['check_in_date'])), ENT_QUOTES, 'UTF-8'); ?></td><td class="manager-money"><?php echo htmlspecialchars(formatCurrency((float) ($booking['total_price'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></td><td><span class="manager-booking-status status-<?php echo htmlspecialchars($bookingClass, ENT_QUOTES, 'UTF-8'); ?>"><i></i><?php echo htmlspecialchars(ucfirst($bookingStatus), ENT_QUOTES, 'UTF-8'); ?></span></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="manager-chart-empty manager-empty-table"><span>▤</span><strong>No bookings yet</strong><small>Reservations for this property will appear here.</small></div><?php endif; ?>
            </article>

            <article class="manager-panel manager-activity-panel"><div class="manager-panel-heading"><div><span class="manager-panel-kicker">YOUR AUDIT TRAIL</span><h2>Recent activity</h2><p>Actions recorded for your account</p></div></div>
                <?php if (count($managerActivity) > 0): ?><div class="manager-activity-list"><?php foreach ($managerActivity as $activity): ?><div class="manager-activity-item"><span class="manager-activity-icon"><svg viewBox="0 0 24 24"><path d="M12 8v4l2.5 2M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 4v5h-5"/></svg></span><div><strong><?php echo htmlspecialchars($activity['action'] ?? 'Activity', ENT_QUOTES, 'UTF-8'); ?></strong><p><?php echo htmlspecialchars($activity['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p><time><?php echo htmlspecialchars(formatDate($activity['created_at'], 'M d, Y · H:i'), ENT_QUOTES, 'UTF-8'); ?></time></div></div><?php endforeach; ?></div><?php else: ?><div class="manager-chart-empty manager-empty-table"><span>◷</span><strong>No recent activity</strong><small>Your recorded account actions will appear here.</small></div><?php endif; ?>
            </article>
        </section>
    <?php endif; ?>
</main>

<?php include_once '../components/layout/manager-footer.php'; ?>

<?php
/**
 * LUXESTAY Admin Dashboard
 * Premium operations overview with live hotel, room, booking and user data.
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('admin');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Page configuration
$pageTitle = 'Dashboard';
$pageDescription = 'LUXESTAY admin dashboard overview';
$additionalCSS = ['../assets/css/admin-dashboard.css'];

// Current operational statistics
$stats = [];

$stmt = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$stats['users_by_role'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stats['total_users'] = (int) array_sum(array_column($stats['users_by_role'], 'count'));

$stmt = $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'inactive'");
$stats['inactive_users'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM hotels");
$stats['total_hotels'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM hotels WHERE status = 'active'");
$stats['active_hotels'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM rooms");
$stats['total_rooms'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'available'");
$stats['available_rooms'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $conn->query("SELECT status, COUNT(*) as count FROM rooms GROUP BY status");
$roomStatusCounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->query("SELECT COUNT(*) as count FROM bookings");
$stats['total_bookings'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE booking_status IN ('confirmed', 'pending')");
$stats['active_bookings'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE booking_status = 'pending'");
$stats['pending_bookings'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $conn->query("SELECT COALESCE(SUM(total_price), 0) as revenue FROM bookings WHERE booking_status = 'completed'");
$stats['total_revenue'] = (float) $stmt->fetch(PDO::FETCH_ASSOC)['revenue'];

$stmt = $conn->query("SELECT booking_status, COUNT(*) as count FROM bookings GROUP BY booking_status");
$stats['bookings_by_status'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Seven-day booking activity and completed revenue. Missing dates are zeroed.
$stmt = $conn->query("SELECT DATE(booking_date) as day,
                      COUNT(*) as bookings,
                      COALESCE(SUM(CASE WHEN booking_status = 'completed' THEN total_price ELSE 0 END), 0) as revenue
                      FROM bookings
                      WHERE booking_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                      GROUP BY DATE(booking_date)
                      ORDER BY day ASC");
$activityByDate = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $activityRow) {
    $activityByDate[$activityRow['day']] = [
        'bookings' => (int) $activityRow['bookings'],
        'revenue' => (float) $activityRow['revenue'],
    ];
}

$revenueSeries = [];
$today = new DateTimeImmutable('today');
for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
    $day = $today->modify('-' . $daysAgo . ' days');
    $dayKey = $day->format('Y-m-d');
    $dayActivity = $activityByDate[$dayKey] ?? ['bookings' => 0, 'revenue' => 0];
    $revenueSeries[] = [
        'key' => $dayKey,
        'label' => $day->format('D'),
        'date_label' => $day->format('M j'),
        'bookings' => $dayActivity['bookings'],
        'revenue' => $dayActivity['revenue'],
    ];
}
$maxDailyBookings = max(array_column($revenueSeries, 'bookings') ?: [0]);
$sevenDayBookings = array_sum(array_column($revenueSeries, 'bookings'));

// Recent bookings
$stmt = $conn->query("SELECT b.*, u.full_name as customer_name, h.hotel_name as hotel_name,
                      r.room_number, rt.type_name
                      FROM bookings b
                      LEFT JOIN users u ON b.customer_id = u.user_id
                      LEFT JOIN rooms r ON b.room_id = r.room_id
                      LEFT JOIN hotels h ON r.hotel_id = h.hotel_id
                      LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
                      ORDER BY b.booking_date DESC
                      LIMIT 10");
$recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent activity logs
$stmt = $conn->query("SELECT a.*, u.username, u.full_name
                      FROM activity_logs a
                      LEFT JOIN users u ON a.user_id = u.user_id
                      ORDER BY a.created_at DESC
                      LIMIT 10");
$recentActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare a safe, data-driven booking status donut.
$statusColors = [
    'confirmed' => '#10B981',
    'pending' => '#F59E0B',
    'completed' => '#2684FF',
    'cancelled' => '#EF4444',
];
$bookingStatusTotal = (int) array_sum(array_column($stats['bookings_by_status'], 'count'));
$donutSegments = [];
$donutOffset = 0;
foreach ($stats['bookings_by_status'] as $statusRow) {
    $statusCount = (int) $statusRow['count'];
    if ($statusCount < 1 || $bookingStatusTotal < 1) {
        continue;
    }
    $segmentEnd = $donutOffset + ($statusCount / $bookingStatusTotal * 100);
    $segmentColor = $statusColors[$statusRow['booking_status']] ?? '#64748B';
    $donutSegments[] = $segmentColor . ' ' . number_format($donutOffset, 2, '.', '') . '% ' . number_format($segmentEnd, 2, '.', '') . '%';
    $donutOffset = $segmentEnd;
}
$bookingDonutStyle = $donutSegments ? 'conic-gradient(' . implode(', ', $donutSegments) . ')' : 'conic-gradient(#24364D 0% 100%)';

$roomStatusColors = [
    'available' => '#2684FF',
    'occupied' => '#10B981',
    'reserved' => '#C9A45C',
    'maintenance' => '#EF4444',
];

// Include LUXESTAY layout components
include_once '../components/layout/admin-header.php';
include_once '../components/layout/admin-sidebar.php';
include_once '../components/layout/admin-topbar.php';
?>

<main class="main-content admin-dashboard" id="main-content">
    <section class="dashboard-welcome" aria-labelledby="dashboard-heading">
        <div>
            <span class="dashboard-eyebrow"><i></i> ADMINISTRATION / OVERVIEW</span>
            <h1 id="dashboard-heading">Good day, <?php echo htmlspecialchars($currentUser['full_name'] ?? 'Administrator', ENT_QUOTES, 'UTF-8'); ?><span>.</span></h1>
            <p>Your hotel operations, brought together in one clear view.</p>
        </div>
        <div class="dashboard-welcome-actions">
            <span class="dashboard-date"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg><?php echo date('l, F j, Y'); ?></span>
            <button class="dashboard-refresh" type="button" onclick="window.location.reload()"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.6 9a7 7 0 0 1 11.6-2L20 12M4 12l2.8 5a7 7 0 0 0 11.6-2"/></svg>Refresh</button>
        </div>
    </section>

    <section class="admin-kpi-grid" aria-label="Current platform statistics">
        <article class="admin-kpi kpi-blue"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7M8 10h.01M12 10h.01M16 10h.01"/></svg></span><span class="kpi-tag">PROPERTY</span></div><div class="kpi-value"><?php echo number_format($stats['total_hotels']); ?></div><div class="kpi-label">Total hotels</div><div class="kpi-foot"><span class="kpi-dot"></span><?php echo number_format($stats['active_hotels']); ?> active properties</div></article>
        <article class="admin-kpi kpi-green"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M3 20V9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v11M2 20h20M6 7V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2M7 12h10M7 16h10"/></svg></span><span class="kpi-tag">INVENTORY</span></div><div class="kpi-value"><?php echo number_format($stats['total_rooms']); ?></div><div class="kpi-label">Total rooms</div><div class="kpi-foot"><span class="kpi-dot"></span><?php echo number_format($stats['available_rooms']); ?> available now</div></article>
        <article class="admin-kpi kpi-violet"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h7"/></svg></span><span class="kpi-tag">RESERVATIONS</span></div><div class="kpi-value"><?php echo number_format($stats['total_bookings']); ?></div><div class="kpi-label">Total bookings</div><div class="kpi-foot"><span class="kpi-dot"></span><?php echo number_format($stats['active_bookings']); ?> pending or confirmed</div></article>
        <article class="admin-kpi kpi-gold"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span><span class="kpi-tag">COMPLETED</span></div><div class="kpi-value kpi-currency">ETB <?php echo number_format($stats['total_revenue'], 0); ?></div><div class="kpi-label">Completed revenue</div><div class="kpi-foot">All-time completed bookings</div></article>
        <article class="admin-kpi kpi-cyan"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0M19 8v6M22 11h-6"/></svg></span><span class="kpi-tag">ACCOUNTS</span></div><div class="kpi-value"><?php echo number_format($stats['total_users']); ?></div><div class="kpi-label">Registered users</div><div class="kpi-foot"><?php echo number_format($stats['inactive_users']); ?> inactive accounts</div></article>
        <article class="admin-kpi kpi-orange"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><span class="kpi-tag">NEEDS REVIEW</span></div><div class="kpi-value"><?php echo number_format($stats['pending_bookings']); ?></div><div class="kpi-label">Pending bookings</div><div class="kpi-foot">Awaiting booking review</div></article>
    </section>

    <section class="dashboard-analytics-grid" aria-label="Bookings and revenue analytics">
        <article class="dashboard-panel revenue-panel">
            <div class="panel-heading"><div><span class="panel-kicker">RESERVATION ACTIVITY</span><h2>Bookings created</h2><p>Last 7 days · grouped by booking date</p></div><span class="panel-period">7 DAYS</span></div>
            <div class="revenue-summary"><span class="revenue-total"><?php echo number_format($sevenDayBookings); ?></span><span class="revenue-caption">bookings in the displayed period</span></div>
            <?php if ($maxDailyBookings > 0): ?>
                <div class="revenue-chart" role="img" aria-label="Booking records created over the last seven days">
                    <div class="chart-y-labels" aria-hidden="true"><span><?php echo number_format($maxDailyBookings); ?> bookings</span><span><?php echo number_format((int) ceil($maxDailyBookings / 2)); ?></span><span>0</span></div>
                    <div class="chart-plot">
                        <div class="chart-guides" aria-hidden="true"><i></i><i></i><i></i></div>
                        <div class="chart-bars">
                            <?php foreach ($revenueSeries as $dayData): ?>
                                <?php $barHeight = $maxDailyBookings > 0 ? round(($dayData['bookings'] / $maxDailyBookings) * 100, 1) : 0; ?>
                                <div class="chart-bar-column" title="<?php echo htmlspecialchars($dayData['date_label'] . ': ' . number_format($dayData['bookings']) . ' bookings · ETB ' . number_format($dayData['revenue'], 2) . ' completed revenue', ENT_QUOTES, 'UTF-8'); ?>">
                                    <span class="chart-bar-value"><?php echo $dayData['bookings'] > 0 ? number_format($dayData['bookings']) : ''; ?></span>
                                    <div class="chart-bar-track"><span class="chart-bar-fill" style="height: <?php echo $barHeight; ?>%"></span></div>
                                    <span class="chart-day"><?php echo htmlspecialchars($dayData['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <ul class="visually-hidden">
                    <?php foreach ($revenueSeries as $dayData): ?>
                        <li><?php echo htmlspecialchars($dayData['date_label'], ENT_QUOTES, 'UTF-8'); ?>: <?php echo number_format($dayData['bookings']); ?> bookings; ETB <?php echo number_format($dayData['revenue'], 2); ?> completed revenue.</li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="chart-empty"><span class="chart-empty-icon">↗</span><strong>No new bookings in this period</strong><span>New reservations will appear here as they are created.</span></div>
            <?php endif; ?>
        </article>

        <article class="dashboard-panel booking-mix-panel">
            <div class="panel-heading"><div><span class="panel-kicker">RESERVATION OVERVIEW</span><h2>Booking status</h2><p>Distribution across all booking records</p></div><a class="panel-link" href="bookings.php" aria-label="View all bookings">↗</a></div>
            <?php if ($bookingStatusTotal > 0): ?>
                <div class="booking-mix-content">
                    <div class="booking-donut" style="--booking-donut: <?php echo htmlspecialchars($bookingDonutStyle, ENT_QUOTES, 'UTF-8'); ?>" role="img" aria-label="<?php echo number_format($bookingStatusTotal); ?> bookings distributed by status"><div><strong><?php echo number_format($bookingStatusTotal); ?></strong><span>bookings</span></div></div>
                    <ul class="booking-legend">
                        <?php foreach ($stats['bookings_by_status'] as $statusRow): ?>
                            <?php
                            $statusKey = strtolower($statusRow['booking_status']);
                            $statusColor = $statusColors[$statusKey] ?? '#64748B';
                            $statusPercentage = $bookingStatusTotal > 0 ? round(((int) $statusRow['count'] / $bookingStatusTotal) * 100) : 0;
                            ?>
                            <li><span class="legend-key" style="--legend-color: <?php echo htmlspecialchars($statusColor, ENT_QUOTES, 'UTF-8'); ?>"></span><span class="legend-status"><?php echo htmlspecialchars(ucfirst($statusKey), ENT_QUOTES, 'UTF-8'); ?></span><strong><?php echo number_format((int) $statusRow['count']); ?></strong><small><?php echo $statusPercentage; ?>%</small></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php else: ?>
                <div class="chart-empty chart-empty-compact"><span class="chart-empty-icon">◌</span><strong>No reservation data yet</strong><span>Status distribution will appear here.</span></div>
            <?php endif; ?>
        </article>

        <article class="dashboard-panel attention-panel">
            <div class="panel-heading"><div><span class="panel-kicker">OPERATIONS</span><h2>Attention queue</h2><p>Current records that may need review</p></div><span class="attention-indicator"><i></i> CURRENT DATA</span></div>
            <a class="attention-item" href="bookings.php"><span class="attention-icon attention-amber"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><span class="attention-copy"><strong>Pending bookings</strong><small>Awaiting review</small></span><span class="attention-count"><?php echo number_format($stats['pending_bookings']); ?></span><span class="attention-arrow">↗</span></a>
            <a class="attention-item" href="users.php"><span class="attention-icon attention-blue"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span><span class="attention-copy"><strong>Inactive accounts</strong><small>Account status</small></span><span class="attention-count"><?php echo number_format($stats['inactive_users']); ?></span><span class="attention-arrow">↗</span></a>
            <a class="attention-item" href="hotels.php"><span class="attention-icon attention-green"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7"/></svg></span><span class="attention-copy"><strong>Active hotels</strong><small>Currently listed</small></span><span class="attention-count"><?php echo number_format($stats['active_hotels']); ?></span><span class="attention-arrow">↗</span></a>
            <a class="attention-footer" href="bookings.php">Review reservations <span aria-hidden="true">→</span></a>
        </article>
    </section>

    <section class="dashboard-detail-grid" aria-label="Hotel operations and recent activity">
        <article class="dashboard-panel bookings-panel">
            <div class="panel-heading"><div><span class="panel-kicker">LATEST GUEST ACTIVITY</span><h2>Recent reservations</h2><p>Most recently created booking records</p></div><a class="panel-action" href="bookings.php">View all <span aria-hidden="true">↗</span></a></div>
            <?php if (count($recentBookings) > 0): ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Booking</th><th>Guest</th><th>Hotel / room</th><th>Check-in</th><th>Status</th><th class="align-right">Amount</th></tr></thead>
                        <tbody>
                            <?php foreach (array_slice($recentBookings, 0, 6) as $booking): ?>
                                <?php
                                $bookingStatus = strtolower($booking['booking_status'] ?? 'unknown');
                                $bookingBadge = [
                                    'confirmed' => 'success',
                                    'pending' => 'warning',
                                    'completed' => 'info',
                                    'cancelled' => 'danger',
                                ][$bookingStatus] ?? 'neutral';
                                $checkInTimestamp = !empty($booking['check_in_date']) ? strtotime($booking['check_in_date']) : false;
                                ?>
                                <tr>
                                    <td><span class="table-booking-id">#<?php echo str_pad((string) $booking['booking_id'], 5, '0', STR_PAD_LEFT); ?></span></td>
                                    <td><span class="table-primary-text"><?php echo htmlspecialchars($booking['customer_name'] ?? 'Guest', ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td><span class="table-primary-text"><?php echo htmlspecialchars($booking['hotel_name'] ?? 'Hotel unavailable', ENT_QUOTES, 'UTF-8'); ?></span><small class="table-secondary-text">Room <?php echo htmlspecialchars((string) ($booking['room_number'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?><?php echo !empty($booking['type_name']) ? ' · ' . htmlspecialchars($booking['type_name'], ENT_QUOTES, 'UTF-8') : ''; ?></small></td>
                                    <td><?php echo $checkInTimestamp ? date('M j, Y', $checkInTimestamp) : '—'; ?></td>
                                    <td><span class="status-pill status-<?php echo htmlspecialchars($bookingBadge, ENT_QUOTES, 'UTF-8'); ?>"><i></i><?php echo htmlspecialchars(ucfirst($bookingStatus), ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td class="align-right table-amount">ETB <?php echo number_format((float) ($booking['total_price'] ?? 0), 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="dashboard-empty"><span class="empty-calendar"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><strong>No bookings yet</strong><span>Reservations will appear here when guests make a booking.</span></div>
            <?php endif; ?>
        </article>

        <article class="dashboard-panel room-status-panel">
            <div class="panel-heading"><div><span class="panel-kicker">INVENTORY SNAPSHOT</span><h2>Room status</h2><p><?php echo number_format($stats['total_rooms']); ?> rooms across the platform</p></div><a class="panel-link" href="hotels.php" aria-label="Manage hotel inventory">↗</a></div>
            <?php if ($stats['total_rooms'] > 0): ?>
                <div class="room-status-list">
                    <?php foreach ($roomStatusCounts as $roomStatus): ?>
                        <?php
                        $roomStatusKey = strtolower($roomStatus['status'] ?? 'other');
                        $roomCount = (int) $roomStatus['count'];
                        $roomPercentage = round(($roomCount / $stats['total_rooms']) * 100, 1);
                        $roomColor = $roomStatusColors[$roomStatusKey] ?? '#64748B';
                        ?>
                        <div class="room-status-row">
                            <div class="room-status-label"><span class="legend-key" style="--legend-color: <?php echo htmlspecialchars($roomColor, ENT_QUOTES, 'UTF-8'); ?>"></span><span><?php echo htmlspecialchars(ucfirst($roomStatusKey), ENT_QUOTES, 'UTF-8'); ?></span><strong><?php echo number_format($roomCount); ?></strong></div>
                            <div class="room-progress"><span style="width: <?php echo min(100, max(0, $roomPercentage)); ?>%; --room-color: <?php echo htmlspecialchars($roomColor, ENT_QUOTES, 'UTF-8'); ?>"></span></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <a class="panel-bottom-link" href="hotels.php">Manage hotel inventory <span aria-hidden="true">→</span></a>
            <?php else: ?>
                <div class="dashboard-empty dashboard-empty-small"><strong>No room inventory</strong><span>Add rooms to see their current status here.</span><a href="hotels.php">Manage hotels <span aria-hidden="true">→</span></a></div>
            <?php endif; ?>
        </article>
    </section>

    <section class="dashboard-bottom-grid" aria-label="Recent system activity and account roles">
        <article class="dashboard-panel activity-panel">
            <div class="panel-heading"><div><span class="panel-kicker">AUDIT TRAIL</span><h2>Recent activity</h2><p>Latest actions recorded on the platform</p></div><a class="panel-action" href="activity-logs.php">View logs <span aria-hidden="true">↗</span></a></div>
            <?php if (count($recentActivity) > 0): ?>
                <div class="activity-feed">
                    <?php foreach (array_slice($recentActivity, 0, 6) as $activity): ?>
                        <div class="feed-item">
                            <span class="feed-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 8v4l2.5 2M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 4v5h-5"/></svg></span>
                            <div class="feed-content"><p><strong><?php echo htmlspecialchars($activity['full_name'] ?? $activity['username'] ?? 'System user', ENT_QUOTES, 'UTF-8'); ?></strong> <?php echo htmlspecialchars($activity['description'] ?? 'performed an action', ENT_QUOTES, 'UTF-8'); ?></p><time datetime="<?php echo htmlspecialchars(date('c', strtotime($activity['created_at'])), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(formatDate($activity['created_at'], 'M d, Y · H:i'), ENT_QUOTES, 'UTF-8'); ?></time></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-empty dashboard-empty-small"><strong>No activity recorded</strong><span>System events will be listed here as they occur.</span></div>
            <?php endif; ?>
        </article>

        <article class="dashboard-panel roles-panel">
            <div class="panel-heading"><div><span class="panel-kicker">ACCESS CONTROL</span><h2>Users by role</h2><p><?php echo number_format($stats['total_users']); ?> registered accounts</p></div><a class="panel-link" href="users.php" aria-label="Manage users">↗</a></div>
            <?php if (count($stats['users_by_role']) > 0): ?>
                <div class="role-list">
                    <?php foreach ($stats['users_by_role'] as $role): ?>
                        <?php $roleCount = (int) $role['count']; $rolePercentage = $stats['total_users'] > 0 ? round(($roleCount / $stats['total_users']) * 100) : 0; ?>
                        <div class="role-row"><div class="role-row-heading"><span><?php echo htmlspecialchars(ucfirst($role['role']), ENT_QUOTES, 'UTF-8'); ?></span><strong><?php echo number_format($roleCount); ?></strong></div><div class="room-progress"><span class="role-progress-fill" style="width: <?php echo min(100, max(0, $rolePercentage)); ?>%"></span></div></div>
                    <?php endforeach; ?>
                </div>
                <a class="panel-bottom-link" href="users.php">Manage users <span aria-hidden="true">→</span></a>
            <?php else: ?>
                <div class="dashboard-empty dashboard-empty-small"><strong>No user accounts</strong><span>User roles will be summarized here.</span></div>
            <?php endif; ?>
        </article>
    </section>
</main>

<?php include_once '../components/layout/admin-footer.php'; ?>

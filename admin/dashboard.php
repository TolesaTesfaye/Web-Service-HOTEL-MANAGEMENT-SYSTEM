<?php
/**
 * LUXESTAY Admin Dashboard
 * Premium admin dashboard with analytics and management overview
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('admin');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Page configuration
$pageTitle = 'Dashboard';
$pageDescription = 'Admin dashboard overview';

// Get statistics
$stats = [];

// Total users by role
$stmt = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$usersByRole = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stats['total_users'] = array_sum(array_column($usersByRole, 'count'));
$stats['users_by_role'] = $usersByRole;

// Total hotels
$stmt = $conn->query("SELECT COUNT(*) as count FROM hotels");
$stats['total_hotels'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Active hotels
$stmt = $conn->query("SELECT COUNT(*) as count FROM hotels WHERE status = 'active'");
$stats['active_hotels'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total rooms
$stmt = $conn->query("SELECT COUNT(*) as count FROM rooms");
$stats['total_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Available rooms
$stmt = $conn->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'available'");
$stats['available_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total bookings
$stmt = $conn->query("SELECT COUNT(*) as count FROM bookings");
$stats['total_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Active bookings (confirmed + pending)
$stmt = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE booking_status IN ('confirmed', 'pending')");
$stats['active_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total revenue (completed bookings)
$stmt = $conn->query("SELECT SUM(total_price) as revenue FROM bookings WHERE booking_status = 'completed'");
$stats['total_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['revenue'] ?? 0;

// Bookings by status
$stmt = $conn->query("SELECT booking_status, COUNT(*) as count FROM bookings GROUP BY booking_status");
$stats['bookings_by_status'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

// Include LUXESTAY layout components
include_once '../components/layout/admin-header.php';
include_once '../components/layout/admin-sidebar.php';
include_once '../components/layout/admin-topbar.php';
?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1 class="page-title">Dashboard Overview</h1>
            <p class="page-subtitle">Welcome back, <?php echo htmlspecialchars($currentUser['full_name']); ?></p>
        </div>
        <div class="page-actions">
            <button class="btn btn-secondary" onclick="location.reload()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M23 4v6h-6M1 20v-6h6"/>
                    <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/>
                </svg>
                Refresh
            </button>
        </div>
    </div>

    <!-- Statistics Cards Grid -->
    <div class="stats-grid">
        <?php
        include_once '../components/ui/stat-card.php';
        
        renderStatCard([
            'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>',
            'value' => number_format($stats['total_users']),
            'label' => 'Total Users',
            'trend' => null,
            'variant' => 'primary'
        ]);
        
        renderStatCard([
            'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>',
            'value' => number_format($stats['total_hotels']),
            'label' => 'Hotels',
            'sublabel' => $stats['active_hotels'] . ' active',
            'variant' => 'success'
        ]);
        
        renderStatCard([
            'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>',
            'value' => number_format($stats['total_rooms']),
            'label' => 'Rooms',
            'sublabel' => $stats['available_rooms'] . ' available',
            'variant' => 'warning'
        ]);
        
        renderStatCard([
            'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>',
            'value' => number_format($stats['total_bookings']),
            'label' => 'Bookings',
            'sublabel' => $stats['active_bookings'] . ' active',
            'variant' => 'info'
        ]);
        ?>
    </div>

    <!-- Content Grid -->
    <div class="dashboard-grid">
        <!-- Recent Bookings Card -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Recent Bookings</h2>
                <a href="bookings.php" class="btn btn-sm btn-ghost">View All</a>
            </div>
            <div class="card-body">
                <?php if (count($recentBookings) > 0): ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Customer</th>
                                    <th>Hotel</th>
                                    <th>Room</th>
                                    <th>Check-in</th>
                                    <th>Status</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($recentBookings, 0, 5) as $booking): ?>
                                    <tr>
                                        <td class="font-mono">#<?php echo str_pad($booking['booking_id'], 5, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo htmlspecialchars($booking['customer_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($booking['hotel_name']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['room_number']) . ' - ' . htmlspecialchars($booking['type_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></td>
                                        <td>
                                            <span class="badge badge-<?php 
                                                echo $booking['booking_status'] === 'confirmed' ? 'success' : 
                                                     ($booking['booking_status'] === 'pending' ? 'warning' : 
                                                     ($booking['booking_status'] === 'completed' ? 'info' : 'danger')); 
                                            ?>">
                                                <?php echo ucfirst($booking['booking_status']); ?>
                                            </span>
                                        </td>
                                        <td class="font-semibold">ETB <?php echo number_format($booking['total_price'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <p>No bookings yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Activity Card -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Recent Activity</h2>
                <a href="activity-logs.php" class="btn btn-sm btn-ghost">View All</a>
            </div>
            <div class="card-body">
                <?php if (count($recentActivity) > 0): ?>
                    <div class="activity-list">
                        <?php foreach (array_slice($recentActivity, 0, 8) as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <polyline points="12 6 12 12 16 14"></polyline>
                                    </svg>
                                </div>
                                <div class="activity-content">
                                    <p class="activity-text">
                                        <strong><?php echo htmlspecialchars($activity['full_name']); ?></strong>
                                        <?php echo htmlspecialchars($activity['description']); ?>
                                    </p>
                                    <span class="activity-time">
                                        <?php echo formatDate($activity['created_at'], 'M d, Y H:i'); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                        </svg>
                        <p>No activity logged yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Booking Status Overview -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Booking Status Distribution</h2>
            </div>
            <div class="card-body">
                <?php if (count($stats['bookings_by_status']) > 0): ?>
                    <div class="status-distribution">
                        <?php foreach ($stats['bookings_by_status'] as $status): ?>
                            <div class="status-item">
                                <div class="status-info">
                                    <span class="badge badge-<?php 
                                        echo $status['booking_status'] === 'confirmed' ? 'success' : 
                                             ($status['booking_status'] === 'pending' ? 'warning' : 
                                             ($status['booking_status'] === 'completed' ? 'info' : 'danger')); 
                                    ?>">
                                        <?php echo ucfirst($status['booking_status']); ?>
                                    </span>
                                    <span class="status-count"><?php echo $status['count']; ?> bookings</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo ($status['count'] / $stats['total_bookings']) * 100; ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No booking data available</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Revenue & Users Card -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">System Overview</h2>
            </div>
            <div class="card-body">
                <div class="metric-list">
                    <div class="metric-item">
                        <div class="metric-icon metric-icon-success">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="12" y1="1" x2="12" y2="23"></line>
                                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="metric-label">Total Revenue</p>
                            <p class="metric-value">ETB <?php echo number_format($stats['total_revenue'], 2); ?></p>
                        </div>
                    </div>
                    
                    <div class="metric-item">
                        <div class="metric-icon metric-icon-primary">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="metric-label">Users by Role</p>
                            <?php foreach ($stats['users_by_role'] as $role): ?>
                                <p class="metric-detail">
                                    <span class="badge badge-sm badge-secondary"><?php echo ucfirst($role['role']); ?></span>
                                    <span><?php echo $role['count']; ?></span>
                                </p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php 
include_once '../components/layout/admin-footer.php';
?>

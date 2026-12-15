<?php
/**
 * LUXESTAY Manager Dashboard
 * Premium manager dashboard with hotel statistics and management overview
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('manager');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Page configuration
$pageTitle = 'Dashboard';
$pageDescription = 'Manager dashboard overview';

// Get manager's hotel assignment
$stmt = $conn->prepare("SELECT h.*, u.full_name as manager_name 
                        FROM hotels h
                        LEFT JOIN users u ON h.manager_id = u.user_id
                        WHERE h.manager_id = ?
                        LIMIT 1");
$stmt->execute([$currentUser['user_id']]);
$hotel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$hotel) {
    $noHotel = true;
    $stats = [];
} else {
    $noHotel = false;
    
    // Get hotel statistics
    $stats = [];
    
    // Total rooms in hotel
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM rooms WHERE hotel_id = ?");
    $stmt->execute([$hotel['hotel_id']]);
    $stats['total_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Available rooms today
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM rooms 
                           WHERE hotel_id = ? AND status = 'available'");
    $stmt->execute([$hotel['hotel_id']]);
    $stats['available_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Occupied rooms
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM rooms 
                           WHERE hotel_id = ? AND status = 'occupied'");
    $stmt->execute([$hotel['hotel_id']]);
    $stats['occupied_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Maintenance rooms
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM rooms 
                           WHERE hotel_id = ? AND status = 'maintenance'");
    $stmt->execute([$hotel['hotel_id']]);
    $stats['maintenance_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total bookings
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings b
                           JOIN rooms r ON b.room_id = r.room_id
                           WHERE r.hotel_id = ?");
    $stmt->execute([$hotel['hotel_id']]);
    $stats['total_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Pending bookings
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings b
                           JOIN rooms r ON b.room_id = r.room_id
                           WHERE r.hotel_id = ? AND b.booking_status = 'pending'");
    $stmt->execute([$hotel['hotel_id']]);
    $stats['pending_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Active bookings (confirmed)
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings b
                           JOIN rooms r ON b.room_id = r.room_id
                           WHERE r.hotel_id = ? 
                           AND b.booking_status = 'confirmed'");
    $stmt->execute([$hotel['hotel_id']]);
    $stats['active_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Today's check-ins
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings b
                           JOIN rooms r ON b.room_id = r.room_id
                           WHERE r.hotel_id = ? 
                           AND b.booking_status = 'confirmed'
                           AND DATE(b.check_in_date) = CURDATE()");
    $stmt->execute([$hotel['hotel_id']]);
    $stats['todays_checkins'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Today's check-outs
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings b
                           JOIN rooms r ON b.room_id = r.room_id
                           WHERE r.hotel_id = ? 
                           AND b.booking_status = 'confirmed'
                           AND DATE(b.check_out_date) = CURDATE()");
    $stmt->execute([$hotel['hotel_id']]);
    $stats['todays_checkouts'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // This month's revenue
    $stmt = $conn->prepare("SELECT COALESCE(SUM(b.total_price), 0) as revenue FROM bookings b
                           JOIN rooms r ON b.room_id = r.room_id
                           WHERE r.hotel_id = ?
                           AND b.booking_status IN ('confirmed', 'completed')
                           AND MONTH(b.booking_date) = MONTH(CURDATE())
                           AND YEAR(b.booking_date) = YEAR(CURDATE())");
    $stmt->execute([$hotel['hotel_id']]);
    $stats['monthly_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['revenue'];
    
    // Recent bookings
    $stmt = $conn->prepare("SELECT b.*, u.full_name as customer_name, u.email as customer_email,
                           r.room_number, rt.type_name
                           FROM bookings b
                           LEFT JOIN users u ON b.customer_id = u.user_id
                           JOIN rooms r ON b.room_id = r.room_id
                           JOIN room_types rt ON r.room_type_id = rt.room_type_id
                           WHERE r.hotel_id = ?
                           ORDER BY b.booking_date DESC
                           LIMIT 10");
    $stmt->execute([$hotel['hotel_id']]);
    $recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Rooms by status
    $stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM rooms 
                           WHERE hotel_id = ?
                           GROUP BY status");
    $stmt->execute([$hotel['hotel_id']]);
    $roomsByStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Occupancy rate
    $stats['occupancy_rate'] = $stats['total_rooms'] > 0 
        ? round(($stats['occupied_rooms'] / $stats['total_rooms']) * 100, 1) 
        : 0;
}

// Include LUXESTAY layout components
include_once '../components/layout/manager-header.php';
include_once '../components/layout/manager-sidebar.php';
include_once '../components/layout/manager-topbar.php';
include_once '../components/ui/stat-card.php';
?>

<!-- Main Content -->
<main class="main-content">
    
    <?php if ($noHotel): ?>
        <!-- No Hotel Assigned Alert -->
        <div class="alert alert-warning">
            <div class="alert-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </div>
            <div>
                <div class="alert-title">No Hotel Assigned</div>
                <div class="alert-message">You are not currently assigned to manage any hotel. Please contact the administrator.</div>
            </div>
        </div>
    <?php else: ?>
        
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">Dashboard Overview</h1>
                <p class="page-subtitle">Welcome back, <?php echo htmlspecialchars($currentUser['full_name']); ?></p>
            </div>
            <div class="page-actions">
                <a href="rooms.php" class="btn btn-primary">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <path d="M9 22V12h6v10"></path>
                    </svg>
                    Manage Rooms
                </a>
            </div>
        </div>

        <!-- Hotel Info Card -->
        <div class="card" style="margin-bottom: var(--space-6); background: linear-gradient(135deg, var(--primary-navy) 0%, #1a3a5a 100%); color: white;">
            <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: var(--space-6);">
                <div style="flex: 1; min-width: 300px;">
                    <div style="display: flex; align-items: center; gap: var(--space-3); margin-bottom: var(--space-3);">
                        <div style="width: 56px; height: 56px; background: var(--gold-accent); border-radius: var(--radius-lg); display: flex; align-items: center; justify-content: center; font-size: 1.75rem;">
                            🏨
                        </div>
                        <div>
                            <h2 style="font-size: 1.5rem; margin-bottom: var(--space-1); color: white;"><?php echo htmlspecialchars($hotel['hotel_name']); ?></h2>
                            <div style="color: var(--gold-accent); font-weight: 500;">
                                <?php echo str_repeat('⭐', $hotel['star_rating']); ?> <?php echo $hotel['star_rating']; ?>-Star Hotel
                            </div>
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--space-4); margin-top: var(--space-4);">
                        <div>
                            <div style="display: flex; align-items: center; gap: var(--space-2); color: rgba(255,255,255,0.7); font-size: 0.875rem; margin-bottom: var(--space-1);">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                                Location
                            </div>
                            <div style="font-weight: 500;"><?php echo htmlspecialchars($hotel['city'] ?? 'N/A'); ?></div>
                            <div style="font-size: 0.875rem; color: rgba(255,255,255,0.8);"><?php echo htmlspecialchars($hotel['address'] ?? 'N/A'); ?></div>
                        </div>
                        <div>
                            <div style="display: flex; align-items: center; gap: var(--space-2); color: rgba(255,255,255,0.7); font-size: 0.875rem; margin-bottom: var(--space-1);">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                </svg>
                                Contact
                            </div>
                            <div style="font-weight: 500;"><?php echo htmlspecialchars($hotel['phone'] ?? 'N/A'); ?></div>
                            <div style="font-size: 0.875rem; color: rgba(255,255,255,0.8);"><?php echo htmlspecialchars($hotel['email'] ?? 'N/A'); ?></div>
                        </div>
                    </div>
                </div>
                <div style="text-align: center; padding: var(--space-4); background: rgba(255,255,255,0.1); border-radius: var(--radius-lg); min-width: 180px;">
                    <div style="font-size: 0.875rem; color: rgba(255,255,255,0.7); margin-bottom: var(--space-2);">Occupancy Rate</div>
                    <div style="font-size: 3rem; font-weight: 700; color: var(--gold-accent); line-height: 1;"><?php echo $stats['occupancy_rate']; ?>%</div>
                    <div style="font-size: 0.875rem; color: rgba(255,255,255,0.8); margin-top: var(--space-2);">
                        <?php echo $stats['occupied_rooms']; ?> of <?php echo $stats['total_rooms']; ?> rooms
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Grid -->
        <div class="stats-grid" style="margin-bottom: var(--space-6);">
            <?php
            renderStatCard([
                'icon' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <path d="M9 22V12h6v10"></path>
                          </svg>',
                'value' => $stats['total_rooms'],
                'label' => 'Total Rooms',
                'sublabel' => 'All rooms in hotel',
                'variant' => 'primary'
            ]);
            
            renderStatCard([
                'icon' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                          </svg>',
                'value' => $stats['available_rooms'],
                'label' => 'Available Now',
                'sublabel' => 'Ready to book',
                'variant' => 'success'
            ]);
            
            renderStatCard([
                'icon' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                          </svg>',
                'value' => $stats['occupied_rooms'],
                'label' => 'Occupied',
                'sublabel' => 'Currently in use',
                'variant' => 'warning'
            ]);
            
            renderStatCard([
                'icon' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                          </svg>',
                'value' => $stats['pending_bookings'],
                'label' => 'Pending Bookings',
                'sublabel' => 'Awaiting confirmation',
                'variant' => 'info'
            ]);
            ?>
        </div>

        <!-- Today's Activity -->
        <div class="grid grid-cols-1 lg:grid-cols-3" style="margin-bottom: var(--space-6); display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: var(--space-4);">
            <div class="card">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: var(--space-4);">
                    <h3 style="font-size: 1.125rem; font-weight: 600; color: var(--text-primary);">Today's Check-ins</h3>
                    <div style="width: 40px; height: 40px; background: var(--success-light); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; color: var(--success);">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                            <polyline points="10 17 15 12 10 7"></polyline>
                            <line x1="15" y1="12" x2="3" y2="12"></line>
                        </svg>
                    </div>
                </div>
                <div style="font-size: 2.5rem; font-weight: 700; color: var(--text-primary); margin-bottom: var(--space-2);">
                    <?php echo $stats['todays_checkins']; ?>
                </div>
                <div style="color: var(--text-secondary); font-size: 0.875rem;">Guests arriving today</div>
            </div>

            <div class="card">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: var(--space-4);">
                    <h3 style="font-size: 1.125rem; font-weight: 600; color: var(--text-primary);">Today's Check-outs</h3>
                    <div style="width: 40px; height: 40px; background: var(--warning-light); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; color: var(--warning);">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                    </div>
                </div>
                <div style="font-size: 2.5rem; font-weight: 700; color: var(--text-primary); margin-bottom: var(--space-2);">
                    <?php echo $stats['todays_checkouts']; ?>
                </div>
                <div style="color: var(--text-secondary); font-size: 0.875rem;">Guests leaving today</div>
            </div>

            <div class="card">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: var(--space-4);">
                    <h3 style="font-size: 1.125rem; font-weight: 600; color: var(--text-primary);">Monthly Revenue</h3>
                    <div style="width: 40px; height: 40px; background: rgba(201, 164, 92, 0.1); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; color: var(--gold-accent);">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="12" y1="1" x2="12" y2="23"></line>
                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                        </svg>
                    </div>
                </div>
                <div style="font-size: 2.5rem; font-weight: 700; color: var(--text-primary); margin-bottom: var(--space-2);">
                    <?php echo formatCurrency($stats['monthly_revenue']); ?>
                </div>
                <div style="color: var(--text-secondary); font-size: 0.875rem;">This month's earnings</div>
            </div>
        </div>

        <!-- Recent Bookings -->
        <div class="card">
            <div class="card-header" style="display: flex; align-items: center; justify-content: space-between; margin-bottom: var(--space-5);">
                <div>
                    <h2 style="font-size: 1.25rem; font-weight: 600; color: var(--text-primary); margin-bottom: var(--space-1);">Recent Bookings</h2>
                    <p style="font-size: 0.875rem; color: var(--text-secondary);">Latest booking activity for your hotel</p>
                </div>
                <a href="bookings.php" class="btn btn-secondary">
                    View All
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>
            </div>
            
            <?php if (count($recentBookings) > 0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Customer</th>
                                <th>Room</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentBookings as $booking): ?>
                                <tr>
                                    <td><strong>#<?php echo $booking['booking_id']; ?></strong></td>
                                    <td>
                                        <div style="font-weight: 500;"><?php echo htmlspecialchars($booking['customer_name'] ?? 'Guest'); ?></div>
                                        <div style="font-size: 0.875rem; color: var(--text-secondary);"><?php echo htmlspecialchars($booking['customer_email'] ?? 'N/A'); ?></div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 500;">Room <?php echo htmlspecialchars($booking['room_number']); ?></div>
                                        <div style="font-size: 0.875rem; color: var(--text-secondary);"><?php echo htmlspecialchars($booking['type_name']); ?></div>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?></td>
                                    <td><strong><?php echo formatCurrency($booking['total_price']); ?></strong></td>
                                    <td>
                                        <span class="badge badge-<?php echo strtolower($booking['booking_status']); ?>">
                                            <?php echo ucfirst($booking['booking_status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </div>
                    <h3 class="empty-state-title">No bookings yet</h3>
                    <p class="empty-state-message">When customers book rooms, they will appear here.</p>
                </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>

</main>

<?php
// Include footer component
include_once '../components/layout/manager-footer.php';
?>

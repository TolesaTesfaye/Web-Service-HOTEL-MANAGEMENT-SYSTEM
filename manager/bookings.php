<?php
/**
 * LUXESTAY Manager Bookings Management
 * Premium booking management interface for hotel managers
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('manager');

$pageTitle = 'Bookings';
$pageDescription = 'Manage bookings and reservations';
$customCSS = ['../assets/css/manager-dashboard.css', '../assets/css/manager-bookings.css'];

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Handle hotel selection from query parameter
if (isset($_GET['hotel_id']) && is_numeric($_GET['hotel_id'])) {
    setManagerCurrentHotel($currentUser['user_id'], (int) $_GET['hotel_id']);
}

// Get current hotel (selected or first assigned)
$hotel = getManagerCurrentHotel($currentUser['user_id']);

if (!$hotel) {
    header('Location: dashboard.php');
    exit();
}

// Get all hotels assigned to this manager
$managerHotels = getManagerHotels($currentUser['user_id']);

// Get statistics
$stats = [];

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

// Confirmed bookings
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings b
                       JOIN rooms r ON b.room_id = r.room_id
                       WHERE r.hotel_id = ? AND b.booking_status = 'confirmed'");
$stmt->execute([$hotel['hotel_id']]);
$stats['confirmed_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Completed bookings
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings b
                       JOIN rooms r ON b.room_id = r.room_id
                       WHERE r.hotel_id = ? AND b.booking_status = 'completed'");
$stmt->execute([$hotel['hotel_id']]);
$stats['completed_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Get all bookings for this hotel
$stmt = $conn->prepare("SELECT b.*, u.full_name as customer_name, u.email as customer_email, u.phone as customer_phone,
                        r.room_number, rt.type_name
                        FROM bookings b
                        LEFT JOIN users u ON b.customer_id = u.user_id
                        JOIN rooms r ON b.room_id = r.room_id
                        JOIN room_types rt ON r.room_type_id = rt.room_type_id
                        WHERE r.hotel_id = ?
                        ORDER BY b.booking_date DESC");
$stmt->execute([$hotel['hotel_id']]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Include LUXESTAY layout components
include_once '../components/layout/manager-header.php';
include_once '../components/layout/manager-sidebar.php';
include_once '../components/layout/manager-topbar.php';
include_once '../components/ui/stat-card.php';
?>

<!-- Main Content -->
<main class="main-content manager-bookings" id="main-content">
    
    <!-- Flash Messages -->
    <?php if ($flash && isset($flash['message']) && $flash['message']): ?>
        <div class="alert alert-<?php echo $flash['type']; ?>" style="margin-bottom: var(--space-6);">
            <div class="alert-icon">
                <?php if ($flash['type'] === 'success'): ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                <?php else: ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                <?php endif; ?>
            </div>
            <div>
                <div class="alert-message"><?php echo htmlspecialchars($flash['message']); ?></div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1 class="page-title">Booking Management</h1>
            <p class="page-subtitle">View and manage all bookings for <?php echo htmlspecialchars($hotel['hotel_name']); ?></p>
        </div>
    </div>

    <!-- Statistics Grid -->
    <div class="stats-grid" style="margin-bottom: var(--space-6);">
        <?php
        renderStatCard([
            'icon' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                      </svg>',
            'value' => $stats['total_bookings'],
            'label' => 'Total Bookings',
            'sublabel' => 'All time',
            'variant' => 'primary'
        ]);
        
        renderStatCard([
            'icon' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                      </svg>',
            'value' => $stats['pending_bookings'],
            'label' => 'Pending',
            'sublabel' => 'Awaiting action',
            'variant' => 'warning'
        ]);
        
        renderStatCard([
            'icon' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                      </svg>',
            'value' => $stats['confirmed_bookings'],
            'label' => 'Confirmed',
            'sublabel' => 'Active bookings',
            'variant' => 'info'
        ]);
        
        renderStatCard([
            'icon' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                      </svg>',
            'value' => $stats['completed_bookings'],
            'label' => 'Completed',
            'sublabel' => 'Past bookings',
            'variant' => 'success'
        ]);
        ?>
    </div>

    <!-- Filter Tabs -->
    <div class="card" style="margin-bottom: var(--space-4); padding: var(--space-3);">
        <div style="display: flex; gap: var(--space-2); flex-wrap: wrap;">
            <button class="btn btn-secondary active" onclick="filterBookings('all')" id="filter-all">
                All (<?php echo $stats['total_bookings']; ?>)
            </button>
            <button class="btn btn-secondary" onclick="filterBookings('pending')" id="filter-pending">
                Pending (<?php echo $stats['pending_bookings']; ?>)
            </button>
            <button class="btn btn-secondary" onclick="filterBookings('confirmed')" id="filter-confirmed">
                Confirmed (<?php echo $stats['confirmed_bookings']; ?>)
            </button>
            <button class="btn btn-secondary" onclick="filterBookings('completed')" id="filter-completed">
                Completed (<?php echo $stats['completed_bookings']; ?>)
            </button>
        </div>
    </div>

    <!-- Bookings List -->
    <div class="card">
        <div class="card-header" style="margin-bottom: var(--space-5); padding-bottom: var(--space-4); border-bottom: 1px solid var(--border-color);">
            <div>
                <h2 style="font-size: 1.25rem; font-weight: 600; color: var(--text-primary); margin-bottom: var(--space-1);">All Bookings</h2>
                <p style="font-size: 0.875rem; color: var(--text-secondary);">View and manage booking requests</p>
            </div>
        </div>
        
        <?php if (count($bookings) > 0): ?>
            <div class="table-responsive">
                <table class="table" id="bookingsTable">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Customer</th>
                            <th>Room</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Guests</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <tr data-status="<?php echo strtolower($booking['booking_status']); ?>">
                                <td>
                                    <strong style="color: var(--primary-navy);">#<?php echo $booking['booking_id']; ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-secondary);">
                                        <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 500;"><?php echo htmlspecialchars($booking['customer_name'] ?? 'Guest'); ?></div>
                                    <div style="font-size: 0.875rem; color: var(--text-secondary);"><?php echo htmlspecialchars($booking['customer_email'] ?? 'N/A'); ?></div>
                                    <?php if ($booking['customer_phone']): ?>
                                        <div style="font-size: 0.875rem; color: var(--text-secondary);">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align: middle;">
                                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                            </svg>
                                            <?php echo htmlspecialchars($booking['customer_phone']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-weight: 500;">Room <?php echo htmlspecialchars($booking['room_number']); ?></div>
                                    <div style="font-size: 0.875rem; color: var(--text-secondary);"><?php echo htmlspecialchars($booking['type_name']); ?></div>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></td>
                                <td><?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?></td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: var(--space-1);">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                            <circle cx="12" cy="7" r="4"></circle>
                                        </svg>
                                        <?php echo $booking['num_guests']; ?>
                                    </div>
                                </td>
                                <td><strong style="color: var(--gold-accent);"><?php echo formatCurrency($booking['total_price']); ?></strong></td>
                                <td>
                                    <?php
                                    $statusColors = [
                                        'pending' => 'warning',
                                        'confirmed' => 'info',
                                        'completed' => 'success',
                                        'cancelled' => 'danger'
                                    ];
                                    $statusColor = $statusColors[strtolower($booking['booking_status'])] ?? 'secondary';
                                    ?>
                                    <span class="badge badge-<?php echo $statusColor; ?>">
                                        <?php echo ucfirst($booking['booking_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: var(--space-2);">
                                        <?php if ($booking['booking_status'] === 'pending'): ?>
                                            <button onclick="updateBookingStatus(<?php echo $booking['booking_id']; ?>, 'confirmed')" 
                                                    class="btn btn-success btn-sm" title="Confirm Booking">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                            </button>
                                            <button onclick="updateBookingStatus(<?php echo $booking['booking_id']; ?>, 'cancelled')" 
                                                    class="btn btn-danger btn-sm" title="Cancel Booking">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                                </svg>
                                            </button>
                                        <?php elseif ($booking['booking_status'] === 'confirmed'): ?>
                                            <button onclick="updateBookingStatus(<?php echo $booking['booking_id']; ?>, 'completed')" 
                                                    class="btn btn-success btn-sm" title="Mark as Completed">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                                Complete
                                            </button>
                                        <?php endif; ?>
                                        <button onclick="viewBookingDetails(<?php echo $booking['booking_id']; ?>)" 
                                                class="btn btn-secondary btn-sm" title="View Details">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </button>
                                    </div>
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

</main>

<script>
// Filter bookings by status
function filterBookings(status) {
    const rows = document.querySelectorAll('#bookingsTable tbody tr');
    
    // Update button states
    document.querySelectorAll('[id^="filter-"]').forEach(btn => {
        btn.classList.remove('active');
    });
    document.getElementById('filter-' + status).classList.add('active');
    
    // Filter rows
    rows.forEach(row => {
        const rowStatus = row.getAttribute('data-status');
        if (status === 'all' || rowStatus === status) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Update booking status
function updateBookingStatus(bookingId, newStatus) {
    const confirmMessages = {
        'confirmed': 'Are you sure you want to confirm this booking?',
        'cancelled': 'Are you sure you want to cancel this booking? This action cannot be undone.',
        'completed': 'Mark this booking as completed?'
    };
    
    if (confirm(confirmMessages[newStatus] || 'Update booking status?')) {
        // Create a form and submit
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'includes/update-booking-status.php';
        
        const bookingIdInput = document.createElement('input');
        bookingIdInput.type = 'hidden';
        bookingIdInput.name = 'booking_id';
        bookingIdInput.value = bookingId;
        
        const statusInput = document.createElement('input');
        statusInput.type = 'hidden';
        statusInput.name = 'status';
        statusInput.value = newStatus;
        
        form.appendChild(bookingIdInput);
        form.appendChild(statusInput);
        document.body.appendChild(form);
        form.submit();
    }
}

// View booking details (placeholder for future implementation)
function viewBookingDetails(bookingId) {
    alert('Booking details view coming soon! Booking ID: ' + bookingId);
}
</script>

<?php
// Include footer component
include_once '../components/layout/manager-footer.php';
?>

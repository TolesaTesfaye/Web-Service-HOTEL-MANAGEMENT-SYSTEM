<?php
/**
 * LUXESTAY Customer Bookings Page
 * View and manage all customer bookings
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';

// Must be logged in as customer
requireLogin();
requireRole('customer');

$currentUser = getCurrentUser();

$db = new Database();
$conn = $db->getConnection();

// Get filter
$filter = $_GET['filter'] ?? 'all';

// Build query based on filter
$query = "SELECT b.*, 
          h.hotel_name, h.city, h.country,
          r.room_number,
          rt.type_name
          FROM bookings b
          JOIN rooms r ON b.room_id = r.room_id
          JOIN hotels h ON r.hotel_id = h.hotel_id
          JOIN room_types rt ON r.room_type_id = rt.room_type_id
          WHERE b.customer_id = ?";

$params = [$currentUser['user_id']];

if ($filter === 'upcoming') {
    $query .= " AND b.check_in_date >= CURDATE() AND b.booking_status IN ('confirmed', 'pending')";
} elseif ($filter === 'completed') {
    $query .= " AND b.booking_status = 'completed'";
} elseif ($filter === 'cancelled') {
    $query .= " AND b.booking_status = 'cancelled'";
}

$query .= " ORDER BY b.booking_date DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get stats
$stmt = $conn->prepare("SELECT 
                        COUNT(*) as total_bookings,
                        SUM(CASE WHEN check_in_date >= CURDATE() AND booking_status IN ('confirmed', 'pending') THEN 1 ELSE 0 END) as upcoming,
                        SUM(CASE WHEN booking_status = 'completed' THEN 1 ELSE 0 END) as completed,
                        SUM(CASE WHEN booking_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
                        FROM bookings WHERE customer_id = ?");
$stmt->execute([$currentUser['user_id']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get flash message
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - HMS</title>
    
    <!-- Design System CSS -->
    <link rel="stylesheet" href="../assets/css/design-system/reset.css">
    <link rel="stylesheet" href="../assets/css/design-system/tokens.css">
    <link rel="stylesheet" href="../assets/css/design-system/utilities.css">
    
    <!-- Component CSS -->
    <link rel="stylesheet" href="../assets/css/components/buttons.css">
    <link rel="stylesheet" href="../assets/css/components/cards.css">
    <link rel="stylesheet" href="../assets/css/components/badges.css">
    <link rel="stylesheet" href="../assets/css/components/alerts.css">
    
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg-primary);
        }

        /* Navigation */
        .navbar {
            position: sticky;
            top: 0;
            background: white;
            border-bottom: 1px solid var(--border-color);
            z-index: 100;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .navbar-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
        }

        .navbar-logo {
            font-size: 2rem;
        }

        .navbar-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-navy);
            letter-spacing: 0.5px;
        }

        .navbar-title .accent {
            color: var(--gold-accent);
        }

        .navbar-menu {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .navbar-link {
            color: var(--text-primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .navbar-link:hover {
            color: var(--gold-accent);
        }

        /* Header Section */
        .header-section {
            background: linear-gradient(135deg, var(--primary-navy) 0%, #1a3a5a 100%);
            color: white;
            padding: 3rem 2rem;
        }

        .header-content {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .header-subtitle {
            font-size: 1.125rem;
            opacity: 0.9;
        }

        /* Stats Section */
        .stats-section {
            max-width: 1400px;
            margin: -2rem auto 2rem;
            padding: 0 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--gold-accent);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 0.95rem;
            color: var(--text-secondary);
            font-weight: 500;
        }

        /* Main Container */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem 2rem;
        }

        /* Filters */
        .filters-section {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .filters-tabs {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            border: 2px solid var(--border-color);
            background: white;
            color: var(--text-primary);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .filter-tab:hover {
            border-color: var(--gold-accent);
        }

        .filter-tab.active {
            background: linear-gradient(135deg, var(--gold-accent) 0%, #b8935a 100%);
            color: white;
            border-color: var(--gold-accent);
        }

        /* Bookings List */
        .bookings-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .booking-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
        }

        .booking-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .booking-content {
            display: grid;
            grid-template-columns: auto 1fr auto;
            gap: 1.5rem;
            padding: 1.5rem;
            align-items: center;
        }

        .booking-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
        }

        .booking-info {
            flex: 1;
        }

        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 0.75rem;
        }

        .hotel-name {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .hotel-location {
            font-size: 0.95rem;
            color: var(--text-secondary);
        }

        .booking-number {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-secondary);
            font-family: 'Courier New', monospace;
        }

        .booking-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .detail-label {
            font-size: 0.875rem;
            color: var(--text-secondary);
        }

        .detail-value {
            font-weight: 600;
            color: var(--text-primary);
        }

        .booking-actions {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .action-btn {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            transition: transform 0.2s;
            border: none;
            cursor: pointer;
            white-space: nowrap;
        }

        .action-btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--gold-accent) 0%, #b8935a 100%);
            color: white;
        }

        .btn-outline {
            background: white;
            color: var(--text-primary);
            border: 2px solid var(--border-color);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 12px;
        }

        .empty-icon {
            font-size: 5rem;
            margin-bottom: 1rem;
        }

        .empty-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .empty-text {
            color: var(--text-secondary);
            margin-bottom: 1.5rem;
        }

        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 0.375rem 0.75rem;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .status-confirmed {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        .status-pending {
            background: rgba(234, 179, 8, 0.1);
            color: #d97706;
        }

        .status-completed {
            background: rgba(59, 130, 246, 0.1);
            color: #2563eb;
        }

        .status-cancelled {
            background: rgba(239, 68, 68, 0.1);
            color: var(--error);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .booking-content {
                grid-template-columns: 1fr;
            }

            .booking-actions {
                flex-direction: row;
            }
        }

        @media (max-width: 768px) {
            .header-title {
                font-size: 2rem;
            }

            .navbar-menu {
                display: none;
            }

            .booking-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

    <!-- Navigation -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="index.php" class="navbar-brand">
                <span class="navbar-logo">🏨</span>
                <span class="navbar-title">HMS</span>
            </a>
            <div class="navbar-menu">
                <a href="index.php" class="navbar-link">Home</a>
                <a href="bookings.php" class="navbar-link" style="color: var(--gold-accent);">My Bookings</a>
                <a href="profile.php" class="navbar-link">Profile</a>
                <a href="../auth/logout.php" class="navbar-link">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Header Section -->
    <div class="header-section">
        <div class="header-content">
            <h1 class="header-title">My Bookings</h1>
            <p class="header-subtitle">Manage all your hotel reservations in one place</p>
        </div>
    </div>

    <!-- Stats Section -->
    <div class="stats-section">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_bookings']; ?></div>
                <div class="stat-label">Total Bookings</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['upcoming']; ?></div>
                <div class="stat-label">Upcoming</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['completed']; ?></div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['cancelled']; ?></div>
                <div class="stat-label">Cancelled</div>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="main-container">

        <!-- Flash Message -->
        <?php if ($flash && isset($flash['message']) && $flash['message']): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>" style="margin-bottom: 2rem; border-radius: 12px;">
                <?php echo $flash['message']; ?>
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="filters-section">
            <div class="filters-tabs">
                <a href="?filter=all" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">
                    All Bookings
                </a>
                <a href="?filter=upcoming" class="filter-tab <?php echo $filter === 'upcoming' ? 'active' : ''; ?>">
                    Upcoming
                </a>
                <a href="?filter=completed" class="filter-tab <?php echo $filter === 'completed' ? 'active' : ''; ?>">
                    Completed
                </a>
                <a href="?filter=cancelled" class="filter-tab <?php echo $filter === 'cancelled' ? 'active' : ''; ?>">
                    Cancelled
                </a>
            </div>
        </div>

        <!-- Bookings List -->
        <?php if (count($bookings) > 0): ?>
            <div class="bookings-list">
                <?php foreach ($bookings as $booking): 
                    $checkInDate = new DateTime($booking['check_in_date']);
                    $checkOutDate = new DateTime($booking['check_out_date']);
                    $nights = $checkInDate->diff($checkOutDate)->days;
                ?>
                    <div class="booking-card">
                        <div class="booking-content">
                            <div class="booking-icon">🏨</div>

                            <div class="booking-info">
                                <div class="booking-header">
                                    <div>
                                        <h3 class="hotel-name"><?php echo htmlspecialchars($booking['hotel_name']); ?></h3>
                                        <p class="hotel-location">
                                            📍 <?php echo htmlspecialchars($booking['city']); ?>, <?php echo htmlspecialchars($booking['country']); ?>
                                        </p>
                                    </div>
                                    <div>
                                        <div class="booking-number">#<?php echo $booking['booking_id']; ?></div>
                                        <span class="status-badge status-<?php echo $booking['booking_status']; ?>">
                                            <?php echo ucfirst($booking['booking_status']); ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="booking-details">
                                    <div class="detail-item">
                                        <span class="detail-label">Check-in</span>
                                        <span class="detail-value"><?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Check-out</span>
                                        <span class="detail-value"><?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Room Type</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($booking['type_name']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Room Number</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($booking['room_number']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Duration</span>
                                        <span class="detail-value"><?php echo $nights; ?> Night<?php echo $nights > 1 ? 's' : ''; ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Total Amount</span>
                                        <span class="detail-value" style="color: var(--gold-accent);">
                                            <?php echo formatCurrency($booking['total_price']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="booking-actions">
                                <a href="booking-confirmation.php?booking_id=<?php echo $booking['booking_id']; ?>" class="action-btn btn-primary">
                                    View Details
                                </a>
                                <?php if ($booking['booking_status'] === 'confirmed' || $booking['booking_status'] === 'pending'): ?>
                                    <button class="action-btn btn-outline" onclick="if(confirm('Are you sure you want to cancel this booking?')) location.href='includes/cancel-booking.php?id=<?php echo $booking['booking_id']; ?>'">
                                        Cancel Booking
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">📅</div>
                <h2 class="empty-title">No Bookings Found</h2>
                <p class="empty-text">
                    <?php if ($filter === 'all'): ?>
                        You haven't made any bookings yet. Start exploring our premium hotels!
                    <?php elseif ($filter === 'upcoming'): ?>
                        You don't have any upcoming bookings.
                    <?php elseif ($filter === 'completed'): ?>
                        You don't have any completed bookings yet.
                    <?php else: ?>
                        You don't have any cancelled bookings.
                    <?php endif; ?>
                </p>
                <a href="index.php" class="btn btn-primary" style="display: inline-block; padding: 0.75rem 2rem;">
                    Browse Hotels
                </a>
            </div>
        <?php endif; ?>

    </div>

</body>
</html>

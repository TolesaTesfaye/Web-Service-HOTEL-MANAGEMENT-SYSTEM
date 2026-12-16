<?php
/**
 * LUXESTAY Manager Topbar Component
 * Top navigation bar with hotel info and user menu
 */

$pageTitle = $pageTitle ?? 'Dashboard';
?>

<!-- Main Wrapper -->
<div class="main-wrapper">

<!-- Topbar -->
<header class="topbar">
    <!-- Left Section -->
    <div class="topbar-left">
        <button class="topbar-toggle" aria-label="Toggle sidebar">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
        <h1 class="topbar-title"><?php echo htmlspecialchars($pageTitle); ?></h1>
    </div>

    <!-- Hotel Info (Desktop) -->
    <?php if (isset($hotel) && $hotel): ?>
    <div class="topbar-center" style="display: none; gap: var(--space-2); align-items: center; color: var(--text-secondary); font-size: 0.875rem;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
        </svg>
        <span style="font-weight: 500; color: var(--text-primary);"><?php echo htmlspecialchars($hotel['hotel_name']); ?></span>
        <span style="margin-left: var(--space-2);">•</span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-left: var(--space-2);">
            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
            <circle cx="12" cy="10" r="3"></circle>
        </svg>
        <span><?php echo htmlspecialchars($hotel['city'] ?? 'N/A'); ?></span>
    </div>
    <?php endif; ?>

    <!-- Right Section -->
    <div class="topbar-right">
        <!-- Quick Stats (Desktop) -->
        <?php if (isset($hotel) && $hotel): ?>
        <div style="display: none; gap: var(--space-4); padding-right: var(--space-4); border-right: 1px solid var(--border-color);">
            <div style="text-align: center;">
                <div style="font-size: 0.75rem; color: var(--text-secondary);">Total Rooms</div>
                <div style="font-size: 1.25rem; font-weight: 700; color: var(--primary-navy);" id="topbarTotalRooms">
                    <?php echo isset($stats['total_rooms']) ? $stats['total_rooms'] : '0'; ?>
                </div>
            </div>
            <div style="text-align: center;">
                <div style="font-size: 0.75rem; color: var(--text-secondary);">Available</div>
                <div style="font-size: 1.25rem; font-weight: 700; color: var(--success);" id="topbarAvailableRooms">
                    <?php echo isset($stats['available_rooms']) ? $stats['available_rooms'] : '0'; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Notifications -->
        <div class="dropdown topbar-notification">
            <button class="topbar-icon" data-toggle="dropdown" aria-label="Notifications">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                <?php
                // Check for pending bookings
                if (isset($hotel) && $hotel):
                    $db = new Database();
                    $conn = $db->getConnection();
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings b
                                           JOIN rooms r ON b.room_id = r.room_id
                                           WHERE r.hotel_id = ? AND b.booking_status = 'pending'");
                    $stmt->execute([$hotel['hotel_id']]);
                    $unreadCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    if ($unreadCount > 0):
                ?>
                    <span class="badge-notification"><?php echo $unreadCount; ?></span>
                <?php 
                    endif;
                endif;
                ?>
            </button>
            <div class="dropdown-menu">
                <div style="padding: var(--space-4); border-bottom: 1px solid var(--border-color); font-weight: 600;">
                    Notifications
                </div>
                <?php if (isset($hotel) && $hotel): ?>
                    <?php
                    $stmt = $conn->prepare("SELECT b.*, u.full_name as customer_name, r.room_number
                                           FROM bookings b
                                           LEFT JOIN users u ON b.customer_id = u.user_id
                                           JOIN rooms r ON b.room_id = r.room_id
                                           WHERE r.hotel_id = ? AND b.booking_status = 'pending'
                                           ORDER BY b.booking_date DESC
                                           LIMIT 5");
                    $stmt->execute([$hotel['hotel_id']]);
                    $pendingBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (count($pendingBookings) > 0):
                        foreach ($pendingBookings as $booking):
                    ?>
                        <a href="bookings.php?highlight=<?php echo $booking['booking_id']; ?>" class="dropdown-item">
                            <div style="display: flex; align-items: start; gap: var(--space-2);">
                                <div style="width: 8px; height: 8px; background: var(--warning); border-radius: 50%; margin-top: 6px;"></div>
                                <div>
                                    <div style="font-weight: 500;">New Booking - Room <?php echo htmlspecialchars($booking['room_number']); ?></div>
                                    <div style="font-size: 0.875rem; color: var(--text-secondary);"><?php echo htmlspecialchars($booking['customer_name'] ?? 'Guest'); ?></div>
                                </div>
                            </div>
                        </a>
                    <?php 
                        endforeach;
                    else:
                    ?>
                        <div class="dropdown-item" style="text-align: center; color: var(--text-secondary);">
                            No new notifications
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="dropdown-item" style="text-align: center; color: var(--text-secondary);">
                        No hotel assigned
                    </div>
                <?php endif; ?>
                <div class="dropdown-divider"></div>
                <a href="bookings.php" class="dropdown-item" style="text-align: center; color: var(--gold-accent); font-weight: 500;">
                    View all bookings
                </a>
            </div>
        </div>

        <!-- User Menu -->
        <div class="dropdown">
            <button class="topbar-user" data-toggle="dropdown" aria-label="User menu">
                <div class="topbar-user-avatar">
                    <?php echo htmlspecialchars(strtoupper(substr($currentUser['full_name'] ?? 'M', 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
                </div>
                <div class="topbar-user-info">
                    <div class="topbar-user-name"><?php echo htmlspecialchars($currentUser['full_name']); ?></div>
                    <div class="topbar-user-role">Hotel Manager</div>
                </div>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
            </button>
            <div class="dropdown-menu">
                <a href="profile.php" class="dropdown-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <span>My Profile</span>
                </a>
                <a href="hotel-info.php" class="dropdown-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    <span>Hotel Info</span>
                </a>
                <div class="dropdown-divider"></div>
                <a href="../auth/logout.php" class="dropdown-item danger">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>
</header>

<style>
@media (min-width: 1024px) {
    .topbar-center {
        display: flex !important;
    }
    .topbar-right > div:first-child {
        display: flex !important;
    }
}
</style>

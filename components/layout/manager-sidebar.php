<?php
/**
 * LUXESTAY Manager Sidebar Component
 * Navigation sidebar for manager panel
 */

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>

<!-- Sidebar Backdrop (Mobile) -->
<div class="sidebar-backdrop"></div>

<!-- Sidebar -->
<aside class="sidebar">
    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7"/></svg>
        </div>
        <div class="sidebar-brand-text">HMS</div>
        <button class="sidebar-toggle-btn" type="button" aria-label="Toggle sidebar">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">
        <!-- Main Section -->
        <div class="sidebar-nav-section">
            <div class="sidebar-nav-title">Main</div>
            
            <a href="dashboard.php" class="sidebar-nav-item <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>">
                <span class="sidebar-nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="7"></rect>
                        <rect x="14" y="3" width="7" height="7"></rect>
                        <rect x="14" y="14" width="7" height="7"></rect>
                        <rect x="3" y="14" width="7" height="7"></rect>
                    </svg>
                </span>
                <span class="sidebar-nav-text">Dashboard</span>
            </a>

            <a href="hotel-info.php" class="sidebar-nav-item <?php echo $currentPage === 'hotel-info' ? 'active' : ''; ?>">
                <span class="sidebar-nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                </span>
                <span class="sidebar-nav-text">Hotel Info</span>
            </a>
        </div>

        <!-- Management Section -->
        <div class="sidebar-nav-section">
            <div class="sidebar-nav-title">Management</div>
            
            <a href="rooms.php" class="sidebar-nav-item <?php echo in_array($currentPage, ['rooms', 'room-create', 'room-edit']) ? 'active' : ''; ?>">
                <span class="sidebar-nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <path d="M9 22V12h6v10"></path>
                    </svg>
                </span>
                <span class="sidebar-nav-text">Rooms</span>
            </a>
            
            <a href="amenities.php" class="sidebar-nav-item <?php echo $currentPage === 'amenities' ? 'active' : ''; ?>">
                <span class="sidebar-nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path>
                    </svg>
                </span>
                <span class="sidebar-nav-text">Amenities</span>
            </a>
            
            <a href="bookings.php" class="sidebar-nav-item <?php echo $currentPage === 'bookings' ? 'active' : ''; ?>">
                <span class="sidebar-nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                </span>
                <span class="sidebar-nav-text">Bookings</span>
                <?php
                // Get pending bookings count for manager's hotel
                if (isset($hotel) && $hotel):
                    $db = new Database();
                    $conn = $db->getConnection();
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings b
                                           JOIN rooms r ON b.room_id = r.room_id
                                           WHERE r.hotel_id = ? AND b.booking_status = 'pending'");
                    $stmt->execute([$hotel['hotel_id']]);
                    $pendingCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    if ($pendingCount > 0):
                ?>
                    <span class="sidebar-nav-badge"><?php echo $pendingCount; ?></span>
                <?php 
                    endif;
                endif; 
                ?>
            </a>

            <a href="calendar.php" class="sidebar-nav-item <?php echo $currentPage === 'calendar' ? 'active' : ''; ?>">
                <span class="sidebar-nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                        <path d="M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01M16 18h.01"></path>
                    </svg>
                </span>
                <span class="sidebar-nav-text">Calendar</span>
            </a>
        </div>

        <!-- Developer Section -->
        <div class="sidebar-nav-section">
            <div class="sidebar-nav-title">Developer</div>

            <a href="../api/index.php" class="sidebar-nav-item" target="_blank" rel="noopener">
                <span class="sidebar-nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                </span>
                <span class="sidebar-nav-text">API Documentation</span>
            </a>

            <a href="../index.php#integration" class="sidebar-nav-item">
                <span class="sidebar-nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="16 18 22 12 16 6"></polyline>
                        <polyline points="8 6 2 12 8 18"></polyline>
                    </svg>
                </span>
                <span class="sidebar-nav-text">REST API</span>
            </a>

            <a href="../testing/api-tester.html" class="sidebar-nav-item" target="_blank" rel="noopener">
                <span class="sidebar-nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 3h6"></path>
                        <path d="M10 3v6l-5 9a2 2 0 0 0 1.7 3h10.6a2 2 0 0 0 1.7-3l-5-9V3"></path>
                        <path d="M7.5 15h9"></path>
                    </svg>
                </span>
                <span class="sidebar-nav-text">API Testing</span>
            </a>
        </div>
    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-user-avatar">
                <?php echo htmlspecialchars(strtoupper(substr($currentUser['full_name'] ?? 'M', 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?php echo htmlspecialchars($currentUser['full_name']); ?></div>
                <div class="sidebar-user-role">Hotel Manager</div>
            </div>
        </div>
    </div>
</aside>

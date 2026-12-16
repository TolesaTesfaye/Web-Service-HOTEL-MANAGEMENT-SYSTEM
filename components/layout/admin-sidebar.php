<?php
/**
 * LUXESTAY Admin Sidebar Component
 * Navigation sidebar for admin panel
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
        <div class="sidebar-brand-text">LUXESTAY</div>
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
                <span class="sidebar-nav-icon">📊</span>
                <span class="sidebar-nav-text">Dashboard</span>
            </a>
        </div>

        <!-- Management Section -->
        <div class="sidebar-nav-section">
            <div class="sidebar-nav-title">Management</div>
            
            <a href="users.php" class="sidebar-nav-item <?php echo $currentPage === 'users' || $currentPage === 'user-edit' ? 'active' : ''; ?>">
                <span class="sidebar-nav-icon">👥</span>
                <span class="sidebar-nav-text">Users</span>
                <?php
                // Get pending users count
                $db = new Database();
                $conn = $db->getConnection();
                $stmt = $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'inactive'");
                $pendingCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                if ($pendingCount > 0):
                ?>
                    <span class="sidebar-nav-badge"><?php echo $pendingCount; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="hotels.php" class="sidebar-nav-item <?php echo $currentPage === 'hotels' || $currentPage === 'hotel-edit' ? 'active' : ''; ?>">
                <span class="sidebar-nav-icon">🏨</span>
                <span class="sidebar-nav-text">Hotels</span>
            </a>
            
            <a href="rooms.php" class="sidebar-nav-item <?php echo $currentPage === 'rooms' ? 'active' : ''; ?>">
                <span class="sidebar-nav-icon">🛏️</span>
                <span class="sidebar-nav-text">Rooms</span>
            </a>
            
            <a href="bookings.php" class="sidebar-nav-item <?php echo $currentPage === 'bookings' ? 'active' : ''; ?>">
                <span class="sidebar-nav-icon">📋</span>
                <span class="sidebar-nav-text">Bookings</span>
            </a>
        </div>

        <!-- System Section -->
        <div class="sidebar-nav-section">
            <div class="sidebar-nav-title">System</div>
            
            <a href="activity-logs.php" class="sidebar-nav-item <?php echo $currentPage === 'activity-logs' ? 'active' : ''; ?>">
                <span class="sidebar-nav-icon">📝</span>
                <span class="sidebar-nav-text">Activity Logs</span>
            </a>
        </div>
    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-user-avatar">
                <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
            </div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?php echo htmlspecialchars($currentUser['full_name']); ?></div>
                <div class="sidebar-user-role"><?php echo ucfirst($currentUser['role']); ?></div>
            </div>
        </div>
    </div>
</aside>

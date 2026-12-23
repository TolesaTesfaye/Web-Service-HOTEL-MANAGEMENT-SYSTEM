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
        </div>

        <!-- Management Section -->
        <div class="sidebar-nav-section">
            <div class="sidebar-nav-title">Management</div>
            
            <a href="users.php" class="sidebar-nav-item <?php echo $currentPage === 'users' || $currentPage === 'user-edit' ? 'active' : ''; ?>">
                <span class="sidebar-nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                </span>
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
                <span class="sidebar-nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7"/>
                    </svg>
                </span>
                <span class="sidebar-nav-text">Hotels</span>
            </a>
            
            <a href="rooms.php" class="sidebar-nav-item <?php echo $currentPage === 'rooms' ? 'active' : ''; ?>">
                <span class="sidebar-nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 20v-8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v8M2 20h20M5 10V7a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3"/>
                    </svg>
                </span>
                <span class="sidebar-nav-text">Rooms</span>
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
            </a>
        </div>

        <!-- System Section -->
        <div class="sidebar-nav-section">
            <div class="sidebar-nav-title">System</div>
            
            <a href="activity-logs.php" class="sidebar-nav-item <?php echo $currentPage === 'activity-logs' ? 'active' : ''; ?>">
                <span class="sidebar-nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                </span>
                <span class="sidebar-nav-text">Activity Logs</span>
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
                <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
            </div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?php echo htmlspecialchars($currentUser['full_name']); ?></div>
                <div class="sidebar-user-role"><?php echo ucfirst($currentUser['role']); ?></div>
            </div>
        </div>
    </div>
</aside>

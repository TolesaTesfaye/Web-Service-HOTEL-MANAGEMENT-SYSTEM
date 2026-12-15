<?php
/**
 * LUXESTAY Admin Topbar Component
 * Top navigation bar with search and user menu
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

    <!-- Search (Desktop) -->
    <div class="topbar-search">
        <div class="search-input">
            <span class="search-input-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>
            </span>
            <input type="text" class="form-input" placeholder="Search..." id="globalSearch">
        </div>
    </div>

    <!-- Right Section -->
    <div class="topbar-right">
        <!-- Notifications -->
        <div class="dropdown topbar-notification">
            <button class="topbar-icon" data-toggle="dropdown" aria-label="Notifications">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                <?php
                // Check for unread notifications (placeholder)
                $unreadCount = 3;
                if ($unreadCount > 0):
                ?>
                    <span class="badge-notification"><?php echo $unreadCount; ?></span>
                <?php endif; ?>
            </button>
            <div class="dropdown-menu">
                <div style="padding: var(--space-4); border-bottom: 1px solid var(--border-color);">
                    <strong>Notifications</strong>
                </div>
                <a href="#" class="dropdown-item">
                    <span>New booking received</span>
                </a>
                <a href="#" class="dropdown-item">
                    <span>Hotel approved</span>
                </a>
                <a href="#" class="dropdown-item">
                    <span>New user registered</span>
                </a>
                <div class="dropdown-divider"></div>
                <a href="#" class="dropdown-item text-center">
                    <span>View all notifications</span>
                </a>
            </div>
        </div>

        <!-- User Menu -->
        <div class="dropdown">
            <button class="topbar-user" data-toggle="dropdown" aria-label="User menu">
                <div class="topbar-user-avatar">
                    <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
                </div>
                <div class="topbar-user-info">
                    <div class="topbar-user-name"><?php echo htmlspecialchars($currentUser['full_name']); ?></div>
                    <div class="topbar-user-role"><?php echo ucfirst($currentUser['role']); ?></div>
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

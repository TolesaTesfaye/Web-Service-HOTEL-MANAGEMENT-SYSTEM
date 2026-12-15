<?php
/**
 * LUXESTAY Hotel Management
 * Admin hotel management page
 */

require_once '../includes/functions.php';
requireRole('admin');

$currentUser = getCurrentUser();

// Page configuration
$pageTitle = 'Hotel Management';
$pageDescription = 'Manage hotels';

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
            <h1 class="page-title">Hotel Management</h1>
            <p class="page-subtitle">Manage all hotels in the system</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="text-align: center; padding: 60px 20px;">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-bottom: 20px; color: #C9A45C;">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            <h1 style="font-size: 2em; margin-bottom: 20px; color: #14243A;">Hotel Management</h1>
            <p style="color: #666; line-height: 1.6; max-width: 600px; margin: 0 auto;">
                Full hotel management interface will be implemented in Phase 3.<br>
                This will include hotel listing, creation, editing, and status management.
            </p>
            <a href="dashboard.php" class="btn btn-primary" style="margin-top: 30px;">
                ← Back to Dashboard
            </a>
        </div>
    </div>
</main>

<?php 
include_once '../components/layout/admin-footer.php';
?>

<?php
/**
 * LUXESTAY Bookings Management
 * Admin bookings management page
 */

require_once '../includes/functions.php';
requireRole('admin');

$currentUser = getCurrentUser();

// Page configuration
$pageTitle = 'All Bookings';
$pageDescription = 'Manage all bookings';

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
            <h1 class="page-title">All Bookings</h1>
            <p class="page-subtitle">Manage all hotel bookings</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="text-align: center; padding: 60px 20px;">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-bottom: 20px; color: #C9A45C;">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <h1 style="font-size: 2em; margin-bottom: 20px; color: #14243A;">Bookings Management</h1>
            <p style="color: #666; line-height: 1.6; max-width: 600px; margin: 0 auto;">
                Full bookings management interface will be implemented in Phase 3.<br>
                This will include booking listing, filtering, status updates, and detailed views.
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

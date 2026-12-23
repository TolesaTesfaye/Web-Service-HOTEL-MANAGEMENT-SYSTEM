<?php
require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('manager');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

$hotel = getManagerCurrentHotel($currentUser['user_id']);

if (!$hotel) {
    header('Location: dashboard.php');
    exit();
}

$pageTitle = 'Add Room';
$pageDescription = 'Create a new room for your hotel';
$customCSS = ['../assets/css/manager-dashboard.css'];

include_once '../components/layout/manager-header.php';
include_once '../components/layout/manager-sidebar.php';
include_once '../components/layout/manager-topbar.php';
?>

<main class="main-content manager-dashboard" id="main-content">
    <div class="page-header">
        <div class="page-header-left">
            <h1 class="page-title">Add Room</h1>
            <p class="page-subtitle">Create a new room for <?php echo htmlspecialchars($hotel['hotel_name']); ?></p>
        </div>
    </div>

    <section class="content-card" style="max-width: 760px; text-align: center; padding: var(--space-10);">
        <div style="font-size: 3rem; margin-bottom: var(--space-4);">🛏️</div>
        <h2 style="margin-bottom: var(--space-3); color: var(--text-primary);">Room creation coming soon</h2>
        <p style="color: var(--text-secondary); margin-bottom: var(--space-6);">
            Room creation will be available in a future update. Rooms are currently managed through the database.
        </p>
        <a href="rooms.php" class="btn btn-primary">Back to Rooms</a>
    </section>
</main>

<?php include_once '../components/layout/manager-footer.php'; ?>

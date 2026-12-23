<?php
/**
 * LUXESTAY Customer Bookings Page
 * View and manage all customer bookings.
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';

// Must be logged in as customer
requireLogin();
requireRole('customer');

$currentUser = getCurrentUser();
$db = new Database();
$conn = $db->getConnection();

// Keep only supported booking filters.
$allowedFilters = ['all', 'upcoming', 'completed', 'cancelled'];
$filter = $_GET['filter'] ?? 'all';
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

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

// Customer booking summary
$stmt = $conn->prepare("SELECT
                        COUNT(*) as total_bookings,
                        SUM(CASE WHEN check_in_date >= CURDATE() AND booking_status IN ('confirmed', 'pending') THEN 1 ELSE 0 END) as upcoming,
                        SUM(CASE WHEN booking_status = 'completed' THEN 1 ELSE 0 END) as completed,
                        SUM(CASE WHEN booking_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
                        FROM bookings WHERE customer_id = ?");
$stmt->execute([$currentUser['user_id']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

// Consume both the legacy customer flash key and the shared flash helper key.
if (isset($_SESSION['flash']) && is_array($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
} else {
    $flash = getFlashMessage();
}
$flashClass = (($flash['type'] ?? '') === 'success') ? 'success' : 'error';
$bookingImageVariants = 6;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#080F1B">
    <meta name="description" content="View your LUXESTAY reservations, upcoming stays and completed bookings.">
    <title>My Bookings — LUXESTAY</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/design-system/reset.css">
    <link rel="stylesheet" href="../assets/css/customer-account.css">
    <script src="../assets/js/customer-account.js" defer></script>
    <script src="../assets/js/theme-toggle.js" defer></script>
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="account-header">
        <nav class="account-nav page-width" aria-label="Main navigation">
            <a class="brand" href="index.php" aria-label="HMS home">
                <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M5 25V12.5L16 5l11 7.5V25H5Z"/><path d="M11 25v-7h10v7M11 13h.01M16 13h.01M21 13h.01"/></svg></span>
                <span class="brand-copy"><strong>HMS</strong><small>HOTEL MANAGEMENT</small></span>
            </a>
            <button class="account-nav-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="customer-account-nav"><span></span><span></span><span></span></button>
            <div class="account-nav-menu" id="customer-account-nav">
                <a class="account-nav-link" href="index.php">Discover stays</a>
                <a class="account-nav-link is-active" href="bookings.php" aria-current="page">My bookings</a>
                <a class="account-nav-link" href="profile.php">Profile</a>
                <a class="account-nav-link" href="../api/index.php" target="_blank" rel="noopener">API Documentation</a>
                <a class="account-nav-link" href="../index.php#integration">REST API</a>
                <a class="account-nav-link" href="../testing/api-tester.html" target="_blank" rel="noopener">API Testing</a>
                <a class="account-nav-logout" href="../auth/logout.php">Log out <span aria-hidden="true">↗</span></a>
            </div>
        </nav>
    </header>

    <main id="main-content" class="account-main">
        <section class="account-hero bookings-hero" aria-labelledby="page-title">
            <div class="account-hero-glow" aria-hidden="true"></div>
            <div class="page-width account-hero-inner">
                <div class="account-hero-copy">
                    <span class="account-eyebrow"><i></i> YOUR LUXESTAY JOURNEYS</span>
                    <h1 id="page-title">My <span>bookings.</span></h1>
                    <p>Every stay, all in one place. Review reservation details and keep your upcoming plans close at hand.</p>
                    <span class="welcome-line">Welcome back, <?php echo htmlspecialchars($currentUser['full_name'] ?? 'Guest', ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <a class="hero-action" href="index.php"><span class="hero-action-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4M11 8v6M8 11h6"/></svg></span><span><strong>Find your next stay</strong><small>Explore available hotels</small></span><b aria-hidden="true">↗</b></a>
            </div>
        </section>

        <section class="account-stats page-width" aria-label="Your booking summary">
            <article class="account-stat"><span class="account-stat-icon stat-blue"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><div><strong><?php echo number_format((int) ($stats['total_bookings'] ?? 0)); ?></strong><span>Total bookings</span></div></article>
            <article class="account-stat"><span class="account-stat-icon stat-gold"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><div><strong><?php echo number_format((int) ($stats['upcoming'] ?? 0)); ?></strong><span>Upcoming stays</span></div></article>
            <article class="account-stat"><span class="account-stat-icon stat-green"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></span><div><strong><?php echo number_format((int) ($stats['completed'] ?? 0)); ?></strong><span>Completed stays</span></div></article>
            <article class="account-stat"><span class="account-stat-icon stat-violet"><svg viewBox="0 0 24 24"><path d="M5 5l14 14M19 5 5 19"/><circle cx="12" cy="12" r="9"/></svg></span><div><strong><?php echo number_format((int) ($stats['cancelled'] ?? 0)); ?></strong><span>Cancelled</span></div></article>
        </section>

        <section class="page-width bookings-content" aria-label="Booking history">
            <?php if ($flash && !empty($flash['message'])): ?>
                <div class="account-alert account-alert-<?php echo $flashClass; ?>" role="<?php echo $flashClass === 'error' ? 'alert' : 'status'; ?>" aria-live="polite">
                    <span class="alert-icon" aria-hidden="true"><?php echo $flashClass === 'success' ? '✓' : '!'; ?></span>
                    <span><?php echo nl2br(htmlspecialchars((string) $flash['message'], ENT_QUOTES, 'UTF-8')); ?></span>
                </div>
            <?php endif; ?>

            <div class="bookings-toolbar">
                <div><span class="section-kicker">YOUR RESERVATION HISTORY</span><h2>All stays</h2></div>
                <nav class="booking-filters" aria-label="Filter bookings">
                    <a href="?filter=all" class="filter-link <?php echo $filter === 'all' ? 'is-active' : ''; ?>" <?php echo $filter === 'all' ? 'aria-current="page"' : ''; ?>>All <span><?php echo number_format((int) ($stats['total_bookings'] ?? 0)); ?></span></a>
                    <a href="?filter=upcoming" class="filter-link <?php echo $filter === 'upcoming' ? 'is-active' : ''; ?>" <?php echo $filter === 'upcoming' ? 'aria-current="page"' : ''; ?>>Upcoming <span><?php echo number_format((int) ($stats['upcoming'] ?? 0)); ?></span></a>
                    <a href="?filter=completed" class="filter-link <?php echo $filter === 'completed' ? 'is-active' : ''; ?>" <?php echo $filter === 'completed' ? 'aria-current="page"' : ''; ?>>Completed</a>
                    <a href="?filter=cancelled" class="filter-link <?php echo $filter === 'cancelled' ? 'is-active' : ''; ?>" <?php echo $filter === 'cancelled' ? 'aria-current="page"' : ''; ?>>Cancelled</a>
                </nav>
            </div>

            <?php if (count($bookings) > 0): ?>
                <div class="bookings-list">
                    <?php foreach ($bookings as $bookingIndex => $booking): ?>
                        <?php
                        $checkInDate = new DateTime($booking['check_in_date']);
                        $checkOutDate = new DateTime($booking['check_out_date']);
                        $nights = $checkInDate->diff($checkOutDate)->days;
                        $bookingStatus = strtolower($booking['booking_status'] ?? 'unknown');
                        $safeStatuses = ['confirmed', 'pending', 'completed', 'cancelled'];
                        $statusClass = in_array($bookingStatus, $safeStatuses, true) ? $bookingStatus : 'unknown';
                        $bookingId = (int) $booking['booking_id'];
                        ?>
                        <article class="booking-card" data-reveal>
                            <div class="booking-card-main">
                                <div class="booking-visual booking-visual-<?php echo $bookingIndex % $bookingImageVariants; ?>" aria-hidden="true"><span class="booking-visual-label">LUXESTAY COLLECTION</span><span class="booking-visual-icon"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7"/></svg></span></div>
                                <div class="booking-details-main">
                                    <div class="booking-title-row"><div><span class="booking-id">RESERVATION #<?php echo str_pad((string) $bookingId, 5, '0', STR_PAD_LEFT); ?></span><h3><?php echo htmlspecialchars($booking['hotel_name'] ?? 'Hotel stay', ENT_QUOTES, 'UTF-8'); ?></h3><p class="booking-location"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 7-8 12-8 12S4 17 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><?php echo htmlspecialchars($booking['city'] ?? '', ENT_QUOTES, 'UTF-8'); ?><?php if (!empty($booking['country'])): ?>, <?php echo htmlspecialchars($booking['country'], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></p></div><span class="booking-status status-<?php echo htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8'); ?>"><i></i><?php echo htmlspecialchars(ucfirst($bookingStatus), ENT_QUOTES, 'UTF-8'); ?></span></div>
                                    <div class="booking-meta">
                                        <div><span class="meta-label">CHECK-IN</span><strong><?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></strong></div>
                                        <div><span class="meta-label">CHECK-OUT</span><strong><?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?></strong></div>
                                        <div><span class="meta-label">ROOM</span><strong><?php echo htmlspecialchars($booking['type_name'] ?? 'Room', ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars((string) ($booking['room_number'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></strong></div>
                                        <div><span class="meta-label">DURATION</span><strong><?php echo number_format($nights); ?> night<?php echo $nights === 1 ? '' : 's'; ?></strong></div>
                                    </div>
                                </div>
                                <div class="booking-card-side"><div class="booking-total"><span>TOTAL AMOUNT</span><strong><?php echo htmlspecialchars(formatCurrency((float) ($booking['total_price'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></strong></div><div class="booking-actions"><a href="booking-confirmation.php?booking_id=<?php echo $bookingId; ?>" class="booking-button booking-button-primary">View details <span aria-hidden="true">↗</span></a><?php if (in_array($bookingStatus, ['confirmed', 'pending'], true)): ?><button class="booking-button booking-button-quiet" type="button" data-cancel-booking="includes/cancel-booking.php?id=<?php echo $bookingId; ?>">Cancel booking</button><?php endif; ?></div></div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="booking-empty"><span class="empty-icon"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><span class="section-kicker">A LITTLE SPACE FOR WHAT'S NEXT</span><h2><?php echo $filter === 'all' ? 'Your next stay starts here.' : 'No bookings in this view.'; ?></h2><p><?php if ($filter === 'all'): ?>You haven’t made a reservation yet. Explore our collection and find a stay worth looking forward to.<?php elseif ($filter === 'upcoming'): ?>There are no upcoming reservations right now. When you book a stay, you’ll find it here.<?php elseif ($filter === 'completed'): ?>Completed stays will appear here after your trip.<?php else: ?>There are no cancelled reservations in your history.<?php endif; ?></p><a class="booking-button booking-button-primary" href="index.php">Explore hotels <span aria-hidden="true">→</span></a></div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="account-footer"><div class="page-width"><a href="index.php">LUXESTAY</a><span>Thoughtful stays, beautifully found.</span><a href="#top">Back to top ↑</a></div></footer>
</body>
</html>

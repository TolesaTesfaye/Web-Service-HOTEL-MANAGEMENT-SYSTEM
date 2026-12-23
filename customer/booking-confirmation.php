<?php
/**
 * LUXESTAY Customer Booking Confirmation Page
 * Displays booking, guest, room, payment and hotel details.
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';

// Must be logged in as customer
requireLogin();
requireRole('customer');

$currentUser = getCurrentUser();
$db = new Database();
$conn = $db->getConnection();

// Get booking ID and scope lookup to the authenticated customer.
$bookingId = filter_var($_GET['booking_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$stmt = $conn->prepare("SELECT b.*,
                        h.hotel_name, h.address, h.city, h.country, h.email as hotel_email, h.phone as hotel_phone,
                        r.room_number,
                        rt.type_name, rt.max_occupancy,
                        p.amount as payment_amount, p.payment_method, p.transaction_id, p.payment_date, p.payment_status,
                        u.full_name as guest_name, u.email as guest_email, u.phone as guest_phone
                        FROM bookings b
                        JOIN rooms r ON b.room_id = r.room_id
                        JOIN hotels h ON r.hotel_id = h.hotel_id
                        JOIN room_types rt ON r.room_type_id = rt.room_type_id
                        JOIN users u ON b.customer_id = u.user_id
                        LEFT JOIN payments p ON b.booking_id = p.booking_id
                        WHERE b.booking_id = ? AND b.customer_id = ?");
$stmt->execute([$bookingId, $currentUser['user_id']]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Booking not found.'];
    header('Location: bookings.php');
    exit;
}

$checkInDate = new DateTime($booking['check_in_date']);
$checkOutDate = new DateTime($booking['check_out_date']);
$nights = $checkInDate->diff($checkOutDate)->days;
$bookingStatus = strtolower($booking['booking_status'] ?? 'unknown');
$bookingStatusInfo = [
    'confirmed' => ['label' => 'Booking confirmed!', 'message' => 'Your reservation has been confirmed. Keep these details handy for your arrival.', 'class' => 'confirmed'],
    'pending' => ['label' => 'Booking received', 'message' => 'Your reservation is awaiting confirmation. You can check its status from My Bookings.', 'class' => 'pending'],
    'completed' => ['label' => 'Stay completed', 'message' => 'We hope you had a wonderful stay. Your reservation details are saved below.', 'class' => 'completed'],
    'cancelled' => ['label' => 'Booking cancelled', 'message' => 'This reservation is cancelled. Its details remain available for your records.', 'class' => 'cancelled'],
];
$statusInfo = $bookingStatusInfo[$bookingStatus] ?? ['label' => 'Reservation details', 'message' => 'Review the booking information below.', 'class' => 'neutral'];
$paymentStatus = strtolower($booking['payment_status'] ?? '');
$paymentStatusInfo = [
    'completed' => ['label' => 'Paid', 'class' => 'paid'],
    'paid' => ['label' => 'Paid', 'class' => 'paid'],
    'pending' => ['label' => 'Pending', 'class' => 'pending'],
    'failed' => ['label' => 'Failed', 'class' => 'failed'],
    'refunded' => ['label' => 'Refunded', 'class' => 'refunded'],
];
$paymentInfo = $paymentStatusInfo[$paymentStatus] ?? ['label' => 'Not recorded', 'class' => 'unknown'];
$bookingNumber = (int) $booking['booking_id'];
$hotelPhoneLink = !empty($booking['hotel_phone']) ? preg_replace('/[^0-9+]/', '', $booking['hotel_phone']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#080F1B">
    <meta name="description" content="View your LUXESTAY booking confirmation and stay details.">
    <title><?php echo htmlspecialchars($statusInfo['label'], ENT_QUOTES, 'UTF-8'); ?> — LUXESTAY</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/design-system/reset.css">
    <link rel="stylesheet" href="../assets/css/customer-account.css">
    <link rel="stylesheet" href="../assets/css/customer-confirmation.css">
    <script src="../assets/js/customer-account.js" defer></script>
    <script src="../assets/js/theme-toggle.js" defer></script>
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to confirmation</a>
    <header class="account-header confirmation-header">
        <nav class="account-nav page-width" aria-label="Main navigation">
            <a class="brand" href="index.php" aria-label="HMS home">
                <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M5 25V12.5L16 5l11 7.5V25H5Z"/><path d="M11 25v-7h10v7M11 13h.01M16 13h.01M21 13h.01"/></svg></span>
                <span class="brand-copy"><strong>HMS</strong><small>HOTEL MANAGEMENT</small></span>
            </a>
            <button class="account-nav-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="confirmation-navigation"><span></span><span></span><span></span></button>
            <div class="account-nav-menu" id="confirmation-navigation">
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

    <main id="main-content" class="confirmation-main">
        <section class="confirmation-hero confirmation-state-<?php echo htmlspecialchars($statusInfo['class'], ENT_QUOTES, 'UTF-8'); ?>" aria-labelledby="confirmation-heading">
            <div class="confirmation-glow" aria-hidden="true"></div>
            <div class="page-width confirmation-hero-inner">
                <div class="confirmation-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 7 10 17l-5-5"/></svg></div>
                <div class="confirmation-copy">
                    <span class="confirmation-eyebrow"><i></i> LUXESTAY RESERVATION</span>
                    <h1 id="confirmation-heading"><?php echo htmlspecialchars($statusInfo['label'], ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p><?php echo htmlspecialchars($statusInfo['message'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <div class="confirmation-number"><span>BOOKING NUMBER</span><strong>#<?php echo str_pad((string) $bookingNumber, 5, '0', STR_PAD_LEFT); ?></strong></div>
                </div>
                <div class="confirmation-hero-aside"><span class="hero-aside-label">PROPERTY</span><strong><?php echo htmlspecialchars($booking['hotel_name'], ENT_QUOTES, 'UTF-8'); ?></strong><span><?php echo htmlspecialchars($booking['city'] ?? '', ENT_QUOTES, 'UTF-8'); ?><?php if (!empty($booking['country'])): ?>, <?php echo htmlspecialchars($booking['country'], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></span></div>
            </div>
        </section>

        <section class="page-width confirmation-body" aria-label="Booking confirmation details">
            <div class="stay-summary-strip">
                <div class="stay-summary-item"><span class="stay-summary-icon"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><span><small>CHECK-IN</small><strong><?php echo htmlspecialchars(date('D, M j, Y', strtotime($booking['check_in_date'])), ENT_QUOTES, 'UTF-8'); ?></strong></span></div>
                <span class="stay-summary-divider" aria-hidden="true"></span>
                <div class="stay-summary-item"><span class="stay-summary-icon"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><span><small>CHECK-OUT</small><strong><?php echo htmlspecialchars(date('D, M j, Y', strtotime($booking['check_out_date'])), ENT_QUOTES, 'UTF-8'); ?></strong></span></div>
                <span class="stay-summary-divider" aria-hidden="true"></span>
                <div class="stay-summary-item"><span class="stay-summary-icon stay-summary-gold"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><span><small>LENGTH OF STAY</small><strong><?php echo number_format($nights); ?> night<?php echo $nights === 1 ? '' : 's'; ?></strong></span></div>
                <span class="stay-summary-divider" aria-hidden="true"></span>
                <div class="stay-summary-item"><span class="stay-summary-icon stay-summary-green"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M22 11h-6"/></svg></span><span><small>GUESTS</small><strong><?php echo number_format((int) ($booking['num_guests'] ?? 1)); ?> guest<?php echo (int) ($booking['num_guests'] ?? 1) === 1 ? '' : 's'; ?></strong></span></div>
            </div>

            <div class="confirmation-grid">
                <div class="confirmation-details-column">
                    <article class="confirmation-card">
                        <div class="confirmation-card-heading"><span class="detail-icon detail-blue"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><div><span class="card-kicker">RESERVATION</span><h2>Booking details</h2></div><span class="booking-state-pill state-<?php echo htmlspecialchars($statusInfo['class'], ENT_QUOTES, 'UTF-8'); ?>"><i></i><?php echo htmlspecialchars(ucfirst($bookingStatus), ENT_QUOTES, 'UTF-8'); ?></span></div>
                        <div class="confirmation-data-grid">
                            <div class="confirmation-data"><span>Booking number</span><strong>#<?php echo str_pad((string) $bookingNumber, 5, '0', STR_PAD_LEFT); ?></strong></div>
                            <div class="confirmation-data"><span>Booking date</span><strong><?php echo !empty($booking['booking_date']) ? htmlspecialchars(date('M j, Y', strtotime($booking['booking_date'])), ENT_QUOTES, 'UTF-8') : '—'; ?></strong></div>
                            <div class="confirmation-data"><span>Check-in date</span><strong><?php echo htmlspecialchars(date('M d, Y', strtotime($booking['check_in_date'])), ENT_QUOTES, 'UTF-8'); ?></strong></div>
                            <div class="confirmation-data"><span>Check-out date</span><strong><?php echo htmlspecialchars(date('M d, Y', strtotime($booking['check_out_date'])), ENT_QUOTES, 'UTF-8'); ?></strong></div>
                            <div class="confirmation-data"><span>Duration</span><strong><?php echo number_format($nights); ?> night<?php echo $nights === 1 ? '' : 's'; ?></strong></div>
                            <div class="confirmation-data"><span>Booking status</span><strong><?php echo htmlspecialchars(ucfirst($bookingStatus), ENT_QUOTES, 'UTF-8'); ?></strong></div>
                        </div>
                    </article>

                    <article class="confirmation-card">
                        <div class="confirmation-card-heading"><span class="detail-icon detail-violet"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span><div><span class="card-kicker">PRIMARY GUEST</span><h2>Guest information</h2></div></div>
                        <div class="confirmation-data-grid">
                            <div class="confirmation-data"><span>Guest name</span><strong><?php echo htmlspecialchars($booking['guest_name'] ?? 'Guest', ENT_QUOTES, 'UTF-8'); ?></strong></div>
                            <div class="confirmation-data"><span>Email address</span><strong><?php echo htmlspecialchars($booking['guest_email'] ?? 'Not provided', ENT_QUOTES, 'UTF-8'); ?></strong></div>
                            <div class="confirmation-data"><span>Phone number</span><strong><?php echo htmlspecialchars($booking['guest_phone'] ?? 'Not provided', ENT_QUOTES, 'UTF-8'); ?></strong></div>
                            <?php if (!empty($booking['special_requests'])): ?>
                                <div class="confirmation-data data-wide"><span>Special requests</span><strong class="special-request-value"><?php echo nl2br(htmlspecialchars($booking['special_requests'], ENT_QUOTES, 'UTF-8')); ?></strong></div>
                            <?php endif; ?>
                        </div>
                    </article>

                    <article class="confirmation-card">
                        <div class="confirmation-card-heading"><span class="detail-icon detail-gold"><svg viewBox="0 0 24 24"><path d="M3 20V9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v11M2 20h20M6 7V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2M7 12h10M7 16h10"/></svg></span><div><span class="card-kicker">YOUR ACCOMMODATION</span><h2>Room details</h2></div></div>
                        <div class="confirmation-data-grid">
                            <div class="confirmation-data"><span>Room type</span><strong><?php echo htmlspecialchars($booking['type_name'] ?? 'Room', ENT_QUOTES, 'UTF-8'); ?></strong></div>
                            <div class="confirmation-data"><span>Room number</span><strong><?php echo htmlspecialchars((string) ($booking['room_number'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></strong></div>
                            <div class="confirmation-data"><span>Maximum occupancy</span><strong><?php echo number_format((int) ($booking['max_occupancy'] ?? 0)); ?> guests</strong></div>
                        </div>
                    </article>

                    <article class="confirmation-card hotel-confirmation-card">
                        <div class="confirmation-card-heading"><span class="detail-icon detail-green"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7"/></svg></span><div><span class="card-kicker">YOUR DESTINATION</span><h2>Hotel information</h2></div></div>
                        <div class="hotel-confirmation-content"><div class="hotel-art" aria-hidden="true"><span>LS</span></div><div class="hotel-contact-info"><h3><?php echo htmlspecialchars($booking['hotel_name'], ENT_QUOTES, 'UTF-8'); ?></h3><p class="hotel-address"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 7-8 12-8 12S4 17 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><span><?php echo htmlspecialchars(implode(', ', array_filter([$booking['address'] ?? '', $booking['city'] ?? '', $booking['country'] ?? ''])), ENT_QUOTES, 'UTF-8'); ?></span></p><div class="hotel-contact-links"><?php if (!empty($booking['hotel_email'])): ?><a href="mailto:<?php echo htmlspecialchars($booking['hotel_email'], ENT_QUOTES, 'UTF-8'); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg><?php echo htmlspecialchars($booking['hotel_email'], ENT_QUOTES, 'UTF-8'); ?></a><?php endif; ?><?php if (!empty($hotelPhoneLink)): ?><a href="tel:<?php echo htmlspecialchars($hotelPhoneLink, ENT_QUOTES, 'UTF-8'); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3H5a2 2 0 0 0-2 2c0 8.8 7.2 16 16 16a2 2 0 0 0 2-2v-2l-5-2-2 3a14 14 0 0 1-8-8l3-2-2-5Z"/></svg><?php echo htmlspecialchars($booking['hotel_phone'], ENT_QUOTES, 'UTF-8'); ?></a><?php endif; ?></div></div></div>
                    </article>
                </div>

                <aside class="confirmation-aside" aria-label="Payment summary and next steps">
                    <article class="payment-card">
                        <div class="payment-card-top"><span class="card-kicker">PAYMENT SUMMARY</span><span class="payment-status payment-<?php echo htmlspecialchars($paymentInfo['class'], ENT_QUOTES, 'UTF-8'); ?>"><i></i><?php echo htmlspecialchars($paymentInfo['label'], ENT_QUOTES, 'UTF-8'); ?></span></div>
                        <p class="payment-total-label">Total amount</p><strong class="payment-total"><?php echo htmlspecialchars(formatCurrency((float) ($booking['payment_amount'] ?? $booking['total_price'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></strong>
                        <div class="payment-divider"></div>
                        <div class="payment-data"><span>Payment method</span><strong><?php echo htmlspecialchars(!empty($booking['payment_method']) ? ucfirst(str_replace('_', ' ', $booking['payment_method'])) : 'Not recorded', ENT_QUOTES, 'UTF-8'); ?></strong></div>
                        <div class="payment-data"><span>Transaction ID</span><strong class="transaction-code"><?php echo htmlspecialchars($booking['transaction_id'] ?? 'Not recorded', ENT_QUOTES, 'UTF-8'); ?></strong></div>
                        <div class="payment-data"><span>Payment date</span><strong><?php echo !empty($booking['payment_date']) ? htmlspecialchars(date('M j, Y · g:i A', strtotime($booking['payment_date'])), ENT_QUOTES, 'UTF-8') : 'Not recorded'; ?></strong></div>
                    </article>

                    <div class="confirmation-actions"><a href="index.php" class="confirmation-button button-blue">Book another hotel <span aria-hidden="true">→</span></a><a href="bookings.php" class="confirmation-button button-quiet">View all bookings <span aria-hidden="true">↗</span></a><button type="button" onclick="window.print()" class="confirmation-button button-print"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/></svg>Print confirmation</button></div>

                    <section class="arrival-note" aria-labelledby="arrival-heading"><div class="arrival-heading"><span>✦</span><h2 id="arrival-heading">Before you arrive</h2></div><ul><li>Keep your booking number handy when contacting the property.</li><li>Check-in and check-out times are set by the hotel; confirm directly if needed.</li><li>For changes or cancellation, visit <a href="bookings.php">My Bookings</a> or contact the hotel.</li><li>Bring valid identification for check-in.</li></ul></section>
                    <p class="confirmation-footnote">This page shows the booking and payment information currently recorded in LUXESTAY.</p>
                </aside>
            </div>
        </section>
    </main>

    <footer class="account-footer"><div class="page-width"><a href="index.php">LUXESTAY</a><span>Thoughtful stays, beautifully found.</span><a href="bookings.php">My bookings</a></div></footer>
</body>
</html>

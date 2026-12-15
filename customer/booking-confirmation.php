<?php
/**
 * LUXESTAY Customer Booking Confirmation Page
 * Display booking confirmation and details after successful payment
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';

// Must be logged in as customer
requireLogin();
requireRole('customer');

$currentUser = getCurrentUser();

$db = new Database();
$conn = $db->getConnection();

// Get booking ID
$bookingId = $_GET['booking_id'] ?? 0;

// Get booking details with hotel and room information
$stmt = $conn->prepare("SELECT b.*, 
                        h.hotel_name, h.address, h.city, h.country, h.email as hotel_email, h.phone as hotel_phone,
                        r.room_number,
                        rt.type_name, rt.max_occupancy,
                        p.amount as payment_amount, p.payment_method, p.transaction_id, p.payment_date,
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

// Calculate nights
$checkInDate = new DateTime($booking['check_in_date']);
$checkOutDate = new DateTime($booking['check_out_date']);
$nights = $checkInDate->diff($checkOutDate)->days;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed - HMS</title>
    
    <!-- Design System CSS -->
    <link rel="stylesheet" href="../assets/css/design-system/reset.css">
    <link rel="stylesheet" href="../assets/css/design-system/tokens.css">
    <link rel="stylesheet" href="../assets/css/design-system/utilities.css">
    
    <!-- Component CSS -->
    <link rel="stylesheet" href="../assets/css/components/buttons.css">
    <link rel="stylesheet" href="../assets/css/components/cards.css">
    <link rel="stylesheet" href="../assets/css/components/badges.css">
    
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg-primary);
        }

        /* Navigation */
        .navbar {
            background: white;
            border-bottom: 1px solid var(--border-color);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .navbar-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
        }

        .navbar-logo {
            font-size: 2rem;
        }

        .navbar-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-navy);
            letter-spacing: 0.5px;
        }

        .navbar-title .accent {
            color: var(--gold-accent);
        }

        /* Success Banner */
        .success-banner {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 3rem 2rem;
            text-align: center;
        }

        .success-icon {
            font-size: 5rem;
            margin-bottom: 1rem;
            animation: scaleIn 0.5s ease-out;
        }

        @keyframes scaleIn {
            0% { transform: scale(0); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        .success-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.75rem;
        }

        .success-subtitle {
            font-size: 1.25rem;
            opacity: 0.95;
        }

        .booking-number {
            display: inline-block;
            margin-top: 1rem;
            padding: 0.75rem 1.5rem;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            font-size: 1.125rem;
            font-weight: 600;
            letter-spacing: 1px;
        }

        /* Main Container */
        .main-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem 2rem;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        /* Info Card */
        .info-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-color);
        }

        .card-icon {
            font-size: 1.5rem;
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--bg-secondary);
        }

        .info-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .info-label {
            color: var(--text-secondary);
            font-weight: 500;
        }

        .info-value {
            font-weight: 600;
            color: var(--text-primary);
            text-align: right;
        }

        /* Full Width Card */
        .full-card {
            grid-column: 1 / -1;
        }

        /* Hotel Info */
        .hotel-info {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 1.5rem;
            padding: 1.5rem;
            background: var(--bg-secondary);
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .hotel-image {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
        }

        .hotel-details h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .hotel-location {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
        }

        .hotel-contact {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-top: 0.75rem;
            font-size: 0.95rem;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            color: var(--text-secondary);
        }

        /* Payment Status */
        .payment-status {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
            border-radius: 6px;
            font-weight: 600;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn {
            flex: 1;
            padding: 1rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            transition: transform 0.2s;
            cursor: pointer;
            border: none;
            font-size: 1rem;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--gold-accent) 0%, #b8935a 100%);
            color: white;
        }

        .btn-secondary {
            background: white;
            color: var(--primary-navy);
            border: 2px solid var(--primary-navy);
        }

        .btn-outline {
            background: white;
            color: var(--text-primary);
            border: 2px solid var(--border-color);
        }

        /* Important Notice */
        .notice-box {
            background: rgba(201, 164, 92, 0.1);
            border-left: 4px solid var(--gold-accent);
            padding: 1.5rem;
            border-radius: 8px;
            margin-top: 2rem;
        }

        .notice-title {
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .notice-text {
            color: var(--text-secondary);
            line-height: 1.6;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .hotel-info {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .hotel-image {
                margin: 0 auto;
            }

            .action-buttons {
                flex-direction: column;
            }

            .success-title {
                font-size: 2rem;
            }
        }

        @media print {
            .navbar, .action-buttons, .notice-box {
                display: none;
            }
            
            body {
                background: white;
            }
        }
    </style>
</head>
<body>

    <!-- Navigation -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="index.php" class="navbar-brand">
                <span class="navbar-logo">🏨</span>
                <span class="navbar-title">HMS</span>
            </a>
        </div>
    </nav>

    <!-- Success Banner -->
    <div class="success-banner">
        <div class="success-icon">✅</div>
        <h1 class="success-title">Booking Confirmed!</h1>
        <p class="success-subtitle">Your reservation has been successfully confirmed</p>
        <div class="booking-number">Booking #<?php echo $booking['booking_id']; ?></div>
    </div>

    <!-- Main Container -->
    <div class="main-container">

        <!-- Content Grid -->
        <div class="content-grid">

            <!-- Booking Details -->
            <div class="info-card">
                <div class="card-header">
                    <span class="card-icon">📅</span>
                    <h2 class="card-title">Booking Details</h2>
                </div>
                <div class="info-row">
                    <span class="info-label">Booking Number</span>
                    <span class="info-value"><?php echo $booking['booking_id']; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Check-in Date</span>
                    <span class="info-value"><?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Check-out Date</span>
                    <span class="info-value"><?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Duration</span>
                    <span class="info-value"><?php echo $nights; ?> Night<?php echo $nights > 1 ? 's' : ''; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Booking Status</span>
                    <span class="info-value">
                        <span class="badge badge-success"><?php echo ucfirst($booking['booking_status']); ?></span>
                    </span>
                </div>
            </div>

            <!-- Guest Information -->
            <div class="info-card">
                <div class="card-header">
                    <span class="card-icon">👤</span>
                    <h2 class="card-title">Guest Information</h2>
                </div>
                <div class="info-row">
                    <span class="info-label">Guest Name</span>
                    <span class="info-value"><?php echo htmlspecialchars($booking['guest_name']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email</span>
                    <span class="info-value"><?php echo htmlspecialchars($booking['guest_email']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Phone</span>
                    <span class="info-value"><?php echo htmlspecialchars($booking['guest_phone']); ?></span>
                </div>
                <?php if ($booking['special_requests']): ?>
                    <div class="info-row">
                        <span class="info-label">Special Requests</span>
                        <span class="info-value"><?php echo nl2br(htmlspecialchars($booking['special_requests'])); ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Room Details -->
            <div class="info-card">
                <div class="card-header">
                    <span class="card-icon">🛏️</span>
                    <h2 class="card-title">Room Details</h2>
                </div>
                <div class="info-row">
                    <span class="info-label">Room Type</span>
                    <span class="info-value"><?php echo htmlspecialchars($booking['type_name']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Room Number</span>
                    <span class="info-value"><?php echo htmlspecialchars($booking['room_number']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Max Occupancy</span>
                    <span class="info-value"><?php echo $booking['max_occupancy']; ?> Guests</span>
                </div>
            </div>

            <!-- Payment Information -->
            <div class="info-card">
                <div class="card-header">
                    <span class="card-icon">💳</span>
                    <h2 class="card-title">Payment Information</h2>
                </div>
                <div class="info-row">
                    <span class="info-label">Total Amount</span>
                    <span class="info-value" style="font-size: 1.25rem; color: var(--gold-accent);">
                        <?php echo formatCurrency($booking['total_price']); ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Payment Method</span>
                    <span class="info-value"><?php echo ucfirst(str_replace('_', ' ', $booking['payment_method'] ?? 'N/A')); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Transaction ID</span>
                    <span class="info-value"><?php echo htmlspecialchars($booking['transaction_id'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Payment Date</span>
                    <span class="info-value"><?php echo $booking['payment_date'] ? date('M d, Y g:i A', strtotime($booking['payment_date'])) : 'N/A'; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Payment Status</span>
                    <span class="info-value">
                        <span class="payment-status">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            Paid
                        </span>
                    </span>
                </div>
            </div>

            <!-- Hotel Information -->
            <div class="info-card full-card">
                <div class="card-header">
                    <span class="card-icon">🏨</span>
                    <h2 class="card-title">Hotel Information</h2>
                </div>
                
                <div class="hotel-info">
                    <div class="hotel-image">🏨</div>
                    <div class="hotel-details">
                        <h3><?php echo htmlspecialchars($booking['hotel_name']); ?></h3>
                        <div class="hotel-location">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <span><?php echo htmlspecialchars($booking['address']); ?>, <?php echo htmlspecialchars($booking['city']); ?>, <?php echo htmlspecialchars($booking['country']); ?></span>
                        </div>
                        <div class="hotel-contact">
                            <div class="contact-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                    <polyline points="22,6 12,13 2,6"></polyline>
                                </svg>
                                <span><?php echo htmlspecialchars($booking['hotel_email']); ?></span>
                            </div>
                            <div class="contact-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                </svg>
                                <span><?php echo htmlspecialchars($booking['hotel_phone']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="index.php" class="btn btn-primary">Book Another Hotel</a>
            <a href="bookings.php" class="btn btn-secondary">View All Bookings</a>
            <button onclick="window.print()" class="btn btn-outline">Print Confirmation</button>
        </div>

        <!-- Important Notice -->
        <div class="notice-box">
            <div class="notice-title">📌 Important Information</div>
            <div class="notice-text">
                <p>• A confirmation email has been sent to <strong><?php echo htmlspecialchars($booking['guest_email']); ?></strong></p>
                <p>• Please present your booking number at check-in</p>
                <p>• Check-in time: 3:00 PM | Check-out time: 11:00 AM</p>
                <p>• For any changes or cancellations, please contact the hotel directly or visit your bookings page</p>
                <p>• A valid ID is required at check-in</p>
            </div>
        </div>

    </div>

</body>
</html>

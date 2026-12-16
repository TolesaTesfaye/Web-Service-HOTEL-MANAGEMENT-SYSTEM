<?php
/**
 * LUXESTAY Customer Booking Page
 * Complete booking with guest details and payment information
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';

// Must be logged in as customer
requireLogin();
requireRole('customer');

$currentUser = getCurrentUser();

$db = new Database();
$conn = $db->getConnection();

// Get booking parameters
$hotelId = $_GET['hotel_id'] ?? 0;
$roomId = $_GET['room_id'] ?? 0;
$checkIn = $_GET['check_in'] ?? '';
$checkOut = $_GET['check_out'] ?? '';
$guests = $_GET['guests'] ?? 1;

// Validate dates
if (!$checkIn || !$checkOut) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Please select check-in and check-out dates.'];
    header('Location: search.php');
    exit;
}

$checkInDate = new DateTime($checkIn);
$checkOutDate = new DateTime($checkOut);
$nights = $checkInDate->diff($checkOutDate)->days;

if ($nights < 1) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Check-out date must be after check-in date.'];
    header('Location: search.php');
    exit;
}

// Get hotel details
$stmt = $conn->prepare("SELECT * FROM hotels WHERE hotel_id = ? AND status = 'active'");
$stmt->execute([$hotelId]);
$hotel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$hotel) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Hotel not found.'];
    header('Location: search.php');
    exit;
}

// Get room details
$stmt = $conn->prepare("SELECT r.*, rt.type_name, rt.description as type_description, rt.max_occupancy
                        FROM rooms r
                        JOIN room_types rt ON r.room_type_id = rt.room_type_id
                        WHERE r.room_id = ? AND r.hotel_id = ? AND r.status = 'available'");
$stmt->execute([$roomId, $hotelId]);
$room = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$room) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Room not available.'];
    header("Location: hotel-details.php?id=$hotelId");
    exit;
}

// Calculate total cost
$roomTotal = $room['price_per_night'] * $nights;
$taxRate = 0.10; // 10% tax
$taxAmount = $roomTotal * $taxRate;
$serviceCharge = 50.00; // Fixed service charge
$totalAmount = $roomTotal + $taxAmount + $serviceCharge;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $guestName = trim($_POST['guest_name'] ?? '');
    $guestEmail = trim($_POST['guest_email'] ?? '');
    $guestPhone = trim($_POST['guest_phone'] ?? '');
    $specialRequests = trim($_POST['special_requests'] ?? '');
    $cardNumber = trim($_POST['card_number'] ?? '');
    $cardName = trim($_POST['card_name'] ?? '');
    $cardExpiry = trim($_POST['card_expiry'] ?? '');
    $cardCvv = trim($_POST['card_cvv'] ?? '');

    $errors = [];

    // Validate guest details
    if (empty($guestName)) $errors[] = 'Guest name is required.';
    if (empty($guestEmail) || !filter_var($guestEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (empty($guestPhone)) $errors[] = 'Phone number is required.';

    // Validate payment details (basic validation)
    if (empty($cardNumber) || strlen($cardNumber) < 16) $errors[] = 'Valid card number is required.';
    if (empty($cardName)) $errors[] = 'Cardholder name is required.';
    if (empty($cardExpiry)) $errors[] = 'Card expiry date is required.';
    if (empty($cardCvv) || strlen($cardCvv) < 3) $errors[] = 'Valid CVV is required.';

    if (empty($errors)) {
        try {
            $conn->beginTransaction();

            // Check room is still available
            $stmt = $conn->prepare("SELECT status FROM rooms WHERE room_id = ? FOR UPDATE");
            $stmt->execute([$roomId]);
            $currentRoom = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($currentRoom['status'] !== 'available') {
                throw new Exception('Room is no longer available.');
            }

            // Create booking
            $stmt = $conn->prepare("INSERT INTO bookings 
                                   (customer_id, room_id, check_in_date, check_out_date, num_guests,
                                    total_price, booking_status, special_requests)
                                   VALUES (?, ?, ?, ?, ?, ?, 'confirmed', ?)");
            
            $stmt->execute([
                $currentUser['user_id'],
                $roomId,
                $checkIn,
                $checkOut,
                $guests,
                $totalAmount,
                $specialRequests
            ]);

            $bookingId = $conn->lastInsertId();

            // Update room status to occupied
            $stmt = $conn->prepare("UPDATE rooms SET status = 'occupied' WHERE room_id = ?");
            $stmt->execute([$roomId]);

            // Create payment record (simplified - in production, integrate with payment gateway)
            $stmt = $conn->prepare("INSERT INTO payments 
                                   (booking_id, amount, payment_method, payment_status, transaction_id)
                                   VALUES (?, ?, 'credit_card', 'completed', ?)");
            
            $transactionId = 'TXN' . date('YmdHis') . rand(1000, 9999);
            $stmt->execute([$bookingId, $totalAmount, $transactionId]);

            $conn->commit();

            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Booking confirmed successfully! Your booking ID is #' . $bookingId];
            header("Location: booking-confirmation.php?booking_id=$bookingId");
            exit;

        } catch (Exception $e) {
            $conn->rollBack();
            $errors[] = $e->getMessage();
        }
    }

    if (!empty($errors)) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => implode('<br>', $errors)];
    }
}

// Get flash message
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Your Booking - HMS</title>
    
    <!-- Design System CSS -->
    <link rel="stylesheet" href="../assets/css/design-system/reset.css">
    <link rel="stylesheet" href="../assets/css/design-system/tokens.css">
    <link rel="stylesheet" href="../assets/css/design-system/utilities.css">
    
    <!-- Component CSS -->
    <link rel="stylesheet" href="../assets/css/components/buttons.css">
    <link rel="stylesheet" href="../assets/css/components/cards.css">
    <link rel="stylesheet" href="../assets/css/components/forms.css">
    <link rel="stylesheet" href="../assets/css/components/badges.css">
    <link rel="stylesheet" href="../assets/css/components/alerts.css">
    
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg-primary);
        }

        /* Navigation */
        .navbar {
            position: sticky;
            top: 0;
            background: white;
            border-bottom: 1px solid var(--border-color);
            z-index: 100;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .navbar-container {
            max-width: 1400px;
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

        /* Progress Steps */
        .progress-section {
            background: white;
            border-bottom: 1px solid var(--border-color);
            padding: 2rem;
        }

        .progress-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: center;
            gap: 2rem;
        }

        .progress-step {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--bg-secondary);
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }

        .progress-step.active .step-number {
            background: var(--gold-accent);
            color: white;
        }

        .progress-step.completed .step-number {
            background: var(--success);
            color: white;
        }

        .step-label {
            font-weight: 600;
            color: var(--text-secondary);
        }

        .progress-step.active .step-label {
            color: var(--text-primary);
        }

        /* Main Container */
        .main-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
            align-items: start;
        }

        /* Booking Form */
        .booking-form {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        }

        .form-section {
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid var(--border-color);
        }

        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.95rem;
        }

        .form-label .required {
            color: var(--error);
        }

        .form-input,
        .form-textarea {
            padding: 0.875rem;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .form-input:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--gold-accent);
            box-shadow: 0 0 0 3px rgba(201, 164, 92, 0.1);
        }

        .form-textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-hint {
            font-size: 0.875rem;
            color: var(--text-secondary);
        }

        /* Payment Cards */
        .card-icons {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .card-icon {
            font-size: 1.5rem;
        }

        .secure-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: rgba(34, 197, 94, 0.1);
            border-radius: 6px;
            color: var(--success);
            font-weight: 600;
            font-size: 0.875rem;
            margin-top: 1rem;
        }

        /* Summary Card */
        .summary-card {
            position: sticky;
            top: 100px;
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.12);
            border: 2px solid var(--gold-accent);
        }

        .summary-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1.5rem;
        }

        .summary-hotel {
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .hotel-name {
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .hotel-location {
            font-size: 0.95rem;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .hotel-rating {
            color: var(--gold-accent);
            margin-top: 0.5rem;
        }

        .summary-room {
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: var(--bg-secondary);
            border-radius: 8px;
        }

        .room-name {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .room-features {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            font-size: 0.875rem;
            color: var(--text-secondary);
        }

        .summary-dates {
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .date-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            font-size: 0.95rem;
        }

        .date-label {
            color: var(--text-secondary);
        }

        .date-value {
            font-weight: 600;
            color: var(--text-primary);
        }

        .summary-breakdown {
            margin-bottom: 1.5rem;
        }

        .breakdown-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            font-size: 0.95rem;
        }

        .breakdown-label {
            color: var(--text-secondary);
        }

        .breakdown-value {
            font-weight: 600;
            color: var(--text-primary);
        }

        .summary-total {
            padding-top: 1rem;
            border-top: 2px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .total-label {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .total-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--gold-accent);
        }

        .submit-button {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, var(--gold-accent) 0%, #b8935a 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 1.125rem;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .submit-button:hover {
            transform: translateY(-2px);
        }

        .cancel-link {
            display: block;
            text-align: center;
            margin-top: 1rem;
            color: var(--text-secondary);
            text-decoration: none;
            font-weight: 500;
        }

        .cancel-link:hover {
            color: var(--text-primary);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .main-container {
                grid-template-columns: 1fr;
            }

            .summary-card {
                position: static;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .progress-container {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
    <script src="../assets/js/theme-toggle.js" defer></script>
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

    <!-- Progress Steps -->
    <div class="progress-section">
        <div class="progress-container">
            <div class="progress-step completed">
                <div class="step-number">✓</div>
                <span class="step-label">Select Room</span>
            </div>
            <div class="progress-step active">
                <div class="step-number">2</div>
                <span class="step-label">Guest Details</span>
            </div>
            <div class="progress-step">
                <div class="step-number">3</div>
                <span class="step-label">Confirmation</span>
            </div>
        </div>
    </div>

    <!-- Flash Message -->
    <?php if ($flash && isset($flash['message']) && $flash['message']): ?>
        <div class="alert alert-<?php echo $flash['type']; ?>" style="max-width: 1400px; margin: 2rem auto; margin-bottom: 0; border-radius: 12px;">
            <?php echo $flash['message']; ?>
        </div>
    <?php endif; ?>

    <!-- Main Container -->
    <div class="main-container">

        <!-- Booking Form -->
        <div class="booking-form">
            <form method="POST" action="">

                <!-- Guest Information -->
                <div class="form-section">
                    <h2 class="section-title">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        Guest Information
                    </h2>

                    <div class="form-row">
                        <div class="form-group full-width">
                            <label class="form-label">Full Name <span class="required">*</span></label>
                            <input type="text" name="guest_name" class="form-input" 
                                   value="<?php echo htmlspecialchars($currentUser['full_name'] ?? ''); ?>" 
                                   required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Email Address <span class="required">*</span></label>
                            <input type="email" name="guest_email" class="form-input" 
                                   value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>" 
                                   required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone Number <span class="required">*</span></label>
                            <input type="tel" name="guest_phone" class="form-input" 
                                   placeholder="+1 (555) 000-0000" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Special Requests (Optional)</label>
                        <textarea name="special_requests" class="form-textarea" 
                                  placeholder="Let us know if you have any special requests or requirements..."></textarea>
                        <span class="form-hint">Late check-in, accessibility needs, dietary restrictions, etc.</span>
                    </div>
                </div>

                <!-- Payment Information -->
                <div class="form-section">
                    <h2 class="section-title">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect>
                            <line x1="1" y1="10" x2="23" y2="10"></line>
                        </svg>
                        Payment Information
                    </h2>

                    <div class="card-icons">
                        <span class="card-icon">💳</span>
                        <span class="card-icon">💎</span>
                        <span class="card-icon">🏦</span>
                    </div>

                    <div class="form-row" style="margin-top: 1.5rem;">
                        <div class="form-group full-width">
                            <label class="form-label">Card Number <span class="required">*</span></label>
                            <input type="text" name="card_number" class="form-input" 
                                   placeholder="1234 5678 9012 3456" 
                                   maxlength="19" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group full-width">
                            <label class="form-label">Cardholder Name <span class="required">*</span></label>
                            <input type="text" name="card_name" class="form-input" 
                                   placeholder="JOHN DOE" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Expiry Date <span class="required">*</span></label>
                            <input type="text" name="card_expiry" class="form-input" 
                                   placeholder="MM/YY" maxlength="5" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">CVV <span class="required">*</span></label>
                            <input type="text" name="card_cvv" class="form-input" 
                                   placeholder="123" maxlength="4" required>
                        </div>
                    </div>

                    <div class="secure-badge">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <span>Your payment information is secure and encrypted</span>
                    </div>
                </div>

                <!-- Terms and Conditions -->
                <div class="form-section">
                    <div class="form-group">
                        <label style="display: flex; align-items: start; gap: 0.75rem; cursor: pointer;">
                            <input type="checkbox" required style="margin-top: 0.25rem;">
                            <span class="form-label" style="font-weight: 500;">
                                I agree to the terms and conditions, cancellation policy, and privacy policy. 
                                I understand that my payment will be processed immediately upon confirmation.
                            </span>
                        </label>
                    </div>
                </div>

            </form>
        </div>

        <!-- Summary Card -->
        <aside class="summary-card">
            <h3 class="summary-title">Booking Summary</h3>

            <!-- Hotel Info -->
            <div class="summary-hotel">
                <div class="hotel-name"><?php echo htmlspecialchars($hotel['hotel_name']); ?></div>
                <div class="hotel-location">
                    📍 <?php echo htmlspecialchars($hotel['city']); ?>, <?php echo htmlspecialchars($hotel['country']); ?>
                </div>
                <div class="hotel-rating">
                    <?php echo str_repeat('⭐', $hotel['star_rating']); ?>
                </div>
            </div>

            <!-- Room Info -->
            <div class="summary-room">
                <div class="room-name"><?php echo htmlspecialchars($room['type_name']); ?></div>
                <div class="room-features">
                    <span>👥 Up to <?php echo $room['max_occupancy']; ?> guests</span>
                    <span>📏 Room <?php echo htmlspecialchars($room['room_number']); ?></span>
                </div>
            </div>

            <!-- Dates -->
            <div class="summary-dates">
                <div class="date-row">
                    <span class="date-label">Check-in</span>
                    <span class="date-value"><?php echo date('M d, Y', strtotime($checkIn)); ?></span>
                </div>
                <div class="date-row">
                    <span class="date-label">Check-out</span>
                    <span class="date-value"><?php echo date('M d, Y', strtotime($checkOut)); ?></span>
                </div>
                <div class="date-row">
                    <span class="date-label">Guests</span>
                    <span class="date-value"><?php echo $guests; ?> Guest<?php echo $guests > 1 ? 's' : ''; ?></span>
                </div>
                <div class="date-row">
                    <span class="date-label">Duration</span>
                    <span class="date-value"><?php echo $nights; ?> Night<?php echo $nights > 1 ? 's' : ''; ?></span>
                </div>
            </div>

            <!-- Price Breakdown -->
            <div class="summary-breakdown">
                <div class="breakdown-row">
                    <span class="breakdown-label"><?php echo formatCurrency($room['price_per_night']); ?> × <?php echo $nights; ?> night<?php echo $nights > 1 ? 's' : ''; ?></span>
                    <span class="breakdown-value"><?php echo formatCurrency($roomTotal); ?></span>
                </div>
                <div class="breakdown-row">
                    <span class="breakdown-label">Taxes (10%)</span>
                    <span class="breakdown-value"><?php echo formatCurrency($taxAmount); ?></span>
                </div>
                <div class="breakdown-row">
                    <span class="breakdown-label">Service Charge</span>
                    <span class="breakdown-value"><?php echo formatCurrency($serviceCharge); ?></span>
                </div>
            </div>

            <!-- Total -->
            <div class="summary-total">
                <span class="total-label">Total Amount</span>
                <span class="total-value"><?php echo formatCurrency($totalAmount); ?></span>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="submit-button" onclick="this.closest('form').submit()">
                Confirm Booking
            </button>

            <a href="hotel-details.php?id=<?php echo $hotelId; ?>&check_in=<?php echo urlencode($checkIn); ?>&check_out=<?php echo urlencode($checkOut); ?>&guests=<?php echo urlencode($guests); ?>" class="cancel-link">
                Cancel and Go Back
            </a>
        </aside>

    </div>

    <script>
        // Auto-format card number
        document.querySelector('input[name="card_number"]').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s/g, '');
            let formatted = value.match(/.{1,4}/g)?.join(' ') || value;
            e.target.value = formatted;
        });

        // Auto-format expiry date
        document.querySelector('input[name="card_expiry"]').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            e.target.value = value;
        });

        // CVV numeric only
        document.querySelector('input[name="card_cvv"]').addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/\D/g, '');
        });
    </script>

</body>
</html>

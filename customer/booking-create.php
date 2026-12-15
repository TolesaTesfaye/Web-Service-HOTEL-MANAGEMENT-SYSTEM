<?php
require_once '../includes/functions.php';
require_once '../classes/Database.php';
require_once '../classes/Booking.php';
requireRole('customer');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Get parameters
$roomId = isset($_GET['room_id']) ? (int)$_GET['room_id'] : 0;
$checkIn = isset($_GET['check_in']) ? $_GET['check_in'] : '';
$checkOut = isset($_GET['check_out']) ? $_GET['check_out'] : '';
$guests = isset($_GET['guests']) ? (int)$_GET['guests'] : 1;

if ($roomId <= 0 || empty($checkIn) || empty($checkOut)) {
    header('Location: search.php');
    exit();
}

// Get room details
$stmt = $conn->prepare("SELECT r.*, rt.type_name, rt.max_occupancy, h.hotel_name as hotel_name, h.city, h.address
                        FROM rooms r
                        JOIN room_types rt ON r.room_type_id = rt.room_type_id
                        JOIN hotels h ON r.hotel_id = h.hotel_id
                        WHERE r.room_id = ?");
$stmt->execute([$roomId]);
$room = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$room) {
    header('Location: search.php');
    exit();
}

// Calculate
$nights = calculateNights($checkIn, $checkOut);
$totalPrice = $room['price_per_night'] * $nights;

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $booking = new Booking();
        
        $bookingData = [
            'user_id' => $currentUser['user_id'],
            'room_id' => $roomId,
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'number_of_guests' => $guests,
            'total_price' => $totalPrice,
            'customer_name' => $currentUser['full_name'],
            'customer_email' => $currentUser['email'],
            'customer_phone' => $currentUser['phone'] ?? '',
            'status' => 'confirmed'
        ];
        
        $bookingId = $booking->create($bookingData);
        
        if ($bookingId) {
            logActivity($currentUser['user_id'], 'CREATE_BOOKING', "Created booking #$bookingId for room {$room['room_number']}");
            setFlashMessage('success', "Booking confirmed! Your booking ID is #$bookingId");
            header('Location: bookings.php');
            exit();
        } else {
            $error = 'Failed to create booking. Please try again.';
        }
    } catch (Exception $e) {
        $error = 'Booking failed. The room may no longer be available.';
        error_log("Booking error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Booking</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1000px; margin: 0 auto; padding: 0 20px; }
        .container { max-width: 1000px; margin: 30px auto; padding: 0 20px; }
        .btn { padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block; border: none; cursor: pointer; transition: all 0.3s; font-size: 1em; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-primary { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; width: 100%; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(79, 172, 254, 0.3); }
        .card { background: white; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); margin-bottom: 20px; }
        .card h2 { color: #333; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 20px; }
        .info-item { padding: 15px; background: #f8f9fa; border-radius: 8px; }
        .info-item label { display: block; color: #666; font-size: 0.9em; margin-bottom: 5px; }
        .info-item p { color: #333; font-size: 1.1em; font-weight: 500; }
        .price-breakdown { background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .price-row { display: flex; justify-content: space-between; margin-bottom: 10px; color: #333; }
        .price-row.total { font-size: 1.3em; font-weight: bold; padding-top: 10px; border-top: 2px solid #1976d2; color: #1976d2; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; background: #f8d7da; color: #721c24; }
        .back-link { margin-bottom: 20px; }
        @media (max-width: 768px) {
            .info-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>✅ Confirm Your Booking</h1>
        </div>
    </div>
    
    <div class="container">
        <div class="back-link">
            <a href="hotel-details.php?id=<?php echo $room['hotel_id']; ?>&check_in=<?php echo $checkIn; ?>&check_out=<?php echo $checkOut; ?>&guests=<?php echo $guests; ?>" 
               class="btn btn-secondary">← Back to Hotel</a>
        </div>
        
        <?php if ($error): ?>
            <div class="alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h2>Booking Details</h2>
            
            <div class="info-grid">
                <div class="info-item">
                    <label>Hotel</label>
                    <p><?php echo htmlspecialchars($room['hotel_name']); ?></p>
                </div>
                <div class="info-item">
                    <label>Location</label>
                    <p><?php echo htmlspecialchars($room['city']); ?></p>
                </div>
                <div class="info-item">
                    <label>Room Type</label>
                    <p><?php echo htmlspecialchars($room['type_name']); ?></p>
                </div>
                <div class="info-item">
                    <label>Room Number</label>
                    <p><?php echo htmlspecialchars($room['room_number']); ?></p>
                </div>
                <div class="info-item">
                    <label>Check-in</label>
                    <p><?php echo formatDate($checkIn, 'l, F d, Y'); ?></p>
                </div>
                <div class="info-item">
                    <label>Check-out</label>
                    <p><?php echo formatDate($checkOut, 'l, F d, Y'); ?></p>
                </div>
                <div class="info-item">
                    <label>Number of Nights</label>
                    <p><?php echo $nights; ?></p>
                </div>
                <div class="info-item">
                    <label>Number of Guests</label>
                    <p><?php echo $guests; ?></p>
                </div>
            </div>
            
            <div class="price-breakdown">
                <div class="price-row">
                    <span><?php echo formatCurrency($room['price_per_night']); ?> × <?php echo $nights; ?> night<?php echo $nights > 1 ? 's' : ''; ?></span>
                    <span><?php echo formatCurrency($totalPrice); ?></span>
                </div>
                <div class="price-row total">
                    <span>Total Price</span>
                    <span><?php echo formatCurrency($totalPrice); ?></span>
                </div>
            </div>
            
            <form method="POST" action="">
                <button type="submit" class="btn btn-primary">Confirm Booking</button>
            </form>
        </div>
    </div>
</body>
</html>

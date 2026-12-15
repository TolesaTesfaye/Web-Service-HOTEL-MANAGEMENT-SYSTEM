<?php
require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('customer');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Get parameters
$hotelId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$checkIn = isset($_GET['check_in']) ? $_GET['check_in'] : '';
$checkOut = isset($_GET['check_out']) ? $_GET['check_out'] : '';
$guests = isset($_GET['guests']) ? (int)$_GET['guests'] : 1;

if ($hotelId <= 0 || empty($checkIn) || empty($checkOut)) {
    header('Location: search.php');
    exit();
}

// Get hotel details
$stmt = $conn->prepare("SELECT * FROM hotels WHERE hotel_id = ?");
$stmt->execute([$hotelId]);
$hotel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$hotel) {
    header('Location: search.php');
    exit();
}

// Get hotel amenities
$stmt = $conn->prepare("SELECT a.* FROM amenities a
                        JOIN hotel_amenities ha ON a.amenity_id = ha.amenity_id
                        WHERE ha.hotel_id = ?");
$stmt->execute([$hotelId]);
$amenities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available rooms
$stmt = $conn->prepare("
    SELECT r.*, rt.type_name, rt.max_occupancy, rt.description as type_description
    FROM rooms r
    JOIN room_types rt ON r.room_type_id = rt.room_type_id
    WHERE r.hotel_id = ?
    AND r.status = 'available'
    AND rt.max_occupancy >= ?
    AND r.room_id NOT IN (
        SELECT room_id FROM bookings 
        WHERE booking_status IN ('pending', 'confirmed')
        AND (
            (check_in_date <= ? AND check_out_date > ?)
            OR (check_in_date < ? AND check_out_date >= ?)
            OR (check_in_date >= ? AND check_out_date <= ?)
        )
    )
    ORDER BY r.price_per_night
");
$stmt->execute([
    $hotelId, $guests,
    $checkIn, $checkIn,
    $checkOut, $checkOut,
    $checkIn, $checkOut
]);
$availableRooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate nights
$nights = calculateNights($checkIn, $checkOut);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($hotel['hotel_name']); ?> - Hotel Details</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1400px; margin: 0 auto; padding: 0 20px; }
        .container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .btn { padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block; border: none; cursor: pointer; transition: all 0.3s; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-primary { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(79, 172, 254, 0.3); }
        .back-link { margin-bottom: 20px; }
        .hotel-header { background: white; border-radius: 10px; padding: 30px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); }
        .hotel-header h1 { color: #333; font-size: 2.5em; margin-bottom: 10px; }
        .hotel-meta { display: flex; gap: 30px; color: #666; margin-bottom: 15px; align-items: center; }
        .hotel-rating { color: #ffc107; font-size: 1.3em; }
        .hotel-description { color: #666; line-height: 1.6; margin-top: 15px; }
        .booking-info { background: #e3f2fd; padding: 15px 20px; border-radius: 8px; margin-top: 20px; }
        .booking-info strong { color: #1976d2; }
        .amenities-section { background: white; border-radius: 10px; padding: 25px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); }
        .amenities-section h2 { margin-bottom: 20px; color: #333; }
        .amenities-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; }
        .amenity-item { padding: 15px; background: #f8f9fa; border-radius: 8px; text-align: center; }
        .amenity-item span { font-size: 2em; display: block; margin-bottom: 10px; }
        .rooms-section { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); }
        .rooms-section h2 { margin-bottom: 20px; color: #333; }
        .room-card { border: 2px solid #e0e0e0; border-radius: 10px; padding: 20px; margin-bottom: 20px; }
        .room-card:hover { border-color: #4facfe; }
        .room-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px; }
        .room-title h3 { color: #333; font-size: 1.5em; margin-bottom: 5px; }
        .room-title p { color: #666; }
        .room-price { text-align: right; }
        .room-price .amount { font-size: 2em; font-weight: bold; color: #4facfe; }
        .room-price .label { font-size: 0.9em; color: #666; }
        .room-price .total { margin-top: 5px; color: #333; }
        .room-description { color: #666; line-height: 1.6; margin-bottom: 15px; }
        .room-footer { display: flex; justify-content: space-between; align-items: center; padding-top: 15px; border-top: 1px solid #e0e0e0; }
        .room-capacity { color: #666; }
        .empty-state { text-align: center; padding: 60px 20px; color: #666; }
        .empty-state-icon { font-size: 4em; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🏨 Hotel Details</h1>
        </div>
    </div>
    
    <div class="container">
        <div class="back-link">
            <a href="search.php?city=<?php echo urlencode($hotel['city']); ?>&check_in=<?php echo $checkIn; ?>&check_out=<?php echo $checkOut; ?>&guests=<?php echo $guests; ?>" 
               class="btn btn-secondary">← Back to Search</a>
        </div>
        
        <div class="hotel-header">
            <h1><?php echo htmlspecialchars($hotel['hotel_name']); ?></h1>
            <div class="hotel-meta">
                <div class="hotel-rating">
                    <?php echo str_repeat('⭐', $hotel['star_rating']); ?>
                </div>
                <span>📍 <?php echo htmlspecialchars($hotel['address']); ?>, <?php echo htmlspecialchars($hotel['city']); ?></span>
                <span>📞 <?php echo htmlspecialchars($hotel['phone']); ?></span>
                <span>✉️ <?php echo htmlspecialchars($hotel['email']); ?></span>
            </div>
            <div class="hotel-description">
                <?php echo nl2br(htmlspecialchars($hotel['description'])); ?>
            </div>
            <div class="booking-info">
                <strong>Your Search:</strong> 
                <?php echo formatDate($checkIn, 'M d'); ?> - <?php echo formatDate($checkOut, 'M d, Y'); ?> 
                · <?php echo $nights; ?> night<?php echo $nights > 1 ? 's' : ''; ?> 
                · <?php echo $guests; ?> guest<?php echo $guests > 1 ? 's' : ''; ?>
            </div>
        </div>
        
        <?php if (count($amenities) > 0): ?>
        <div class="amenities-section">
            <h2>Hotel Amenities</h2>
            <div class="amenities-grid">
                <?php foreach ($amenities as $amenity): ?>
                    <div class="amenity-item">
                        <span><?php echo htmlspecialchars($amenity['icon']); ?></span>
                        <strong><?php echo htmlspecialchars($amenity['amenity_name']); ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="rooms-section">
            <h2>Available Rooms (<?php echo count($availableRooms); ?>)</h2>
            
            <?php if (count($availableRooms) > 0): ?>
                <?php foreach ($availableRooms as $room): ?>
                    <?php $totalPrice = $room['price_per_night'] * $nights; ?>
                    <div class="room-card">
                        <div class="room-header">
                            <div class="room-title">
                                <h3><?php echo htmlspecialchars($room['type_name']); ?> - Room <?php echo htmlspecialchars($room['room_number']); ?></h3>
                                <p>Capacity: <?php echo $room['max_occupancy']; ?> guests</p>
                            </div>
                            <div class="room-price">
                                <div class="amount"><?php echo formatCurrency($room['price_per_night']); ?></div>
                                <div class="label">per night</div>
                                <div class="total"><strong>Total: <?php echo formatCurrency($totalPrice); ?></strong></div>
                            </div>
                        </div>
                        <div class="room-description">
                            <?php echo htmlspecialchars($room['type_description']); ?>
                        </div>
                        <div class="room-footer">
                            <div class="room-capacity">
                                👥 Fits <?php echo $room['max_occupancy']; ?> guest<?php echo $room['max_occupancy'] > 1 ? 's' : ''; ?>
                            </div>
                            <a href="booking-create.php?room_id=<?php echo $room['room_id']; ?>&check_in=<?php echo $checkIn; ?>&check_out=<?php echo $checkOut; ?>&guests=<?php echo $guests; ?>" 
                               class="btn btn-primary">Book Now</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">😔</div>
                    <h3>No Rooms Available</h3>
                    <p>No rooms available for <?php echo $guests; ?> guest<?php echo $guests > 1 ? 's' : ''; ?> on these dates. Try different dates or search another hotel.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

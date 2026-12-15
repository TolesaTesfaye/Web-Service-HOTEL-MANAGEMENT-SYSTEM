<?php
require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('customer');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Get flash message
$flash = getFlashMessage();

// Get all customer bookings
$stmt = $conn->prepare("SELECT b.*, h.hotel_name as hotel_name, h.city, h.phone as hotel_phone,
                        r.room_number, rt.type_name
                        FROM bookings b
                        JOIN rooms r ON b.room_id = r.room_id
                        JOIN hotels h ON r.hotel_id = h.hotel_id
                        JOIN room_types rt ON r.room_type_id = rt.room_type_id
                        WHERE b.customer_id = ?
                        ORDER BY b.booking_date DESC");
$stmt->execute([$currentUser['user_id']]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Customer Panel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1400px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        .container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .nav-menu { background: white; border-radius: 10px; padding: 20px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); }
        .nav-menu ul { list-style: none; display: flex; gap: 20px; flex-wrap: wrap; }
        .nav-menu a { text-decoration: none; color: #4facfe; font-weight: 600; padding: 10px 15px; border-radius: 5px; transition: all 0.3s; }
        .nav-menu a:hover, .nav-menu a.active { background: #4facfe; color: white; }
        .btn { padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block; border: none; cursor: pointer; transition: all 0.3s; }
        .btn-logout { background: rgba(255, 255, 255, 0.2); color: white; }
        .btn-danger { background: #dc3545; color: white; padding: 5px 15px; font-size: 0.9em; }
        .btn-danger:hover { background: #c82333; }
        .card { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); }
        .card h2 { color: #333; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        .booking-grid { display: grid; gap: 20px; }
        .booking-card { border: 2px solid #e0e0e0; border-radius: 10px; padding: 20px; transition: all 0.3s; }
        .booking-card:hover { border-color: #4facfe; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1); }
        .booking-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px; }
        .booking-id { font-size: 1.2em; font-weight: bold; color: #4facfe; }
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 0.85em; font-weight: 600; }
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-confirmed { background: #d1ecf1; color: #0c5460; }
        .badge-completed { background: #d4edda; color: #155724; }
        .badge-cancelled { background: #f8d7da; color: #721c24; }
        .booking-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px; }
        .info-item { }
        .info-item label { display: block; color: #666; font-size: 0.85em; margin-bottom: 3px; }
        .info-item p { color: #333; font-weight: 500; }
        .booking-footer { display: flex; justify-content: space-between; align-items: center; padding-top: 15px; border-top: 1px solid #e0e0e0; }
        .booking-price { font-size: 1.3em; font-weight: bold; color: #4facfe; }
        .empty-state { text-align: center; padding: 60px 20px; color: #666; }
        .empty-state-icon { font-size: 4em; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>📅 My Bookings</h1>
            <div class="user-info">
                <span><?php echo htmlspecialchars($currentUser['full_name']); ?></span>
                <a href="../auth/logout.php" class="btn btn-logout">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="search.php">Search Hotels</a></li>
                <li><a href="bookings.php" class="active">My Bookings</a></li>
                <li><a href="profile.php">My Profile</a></li>
                <li><a href="../index.php">← Back to Home</a></li>
            </ul>
        </div>
        
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <h2>All My Bookings (<?php echo count($bookings); ?>)</h2>
            
            <?php if (count($bookings) > 0): ?>
                <div class="booking-grid">
                    <?php foreach ($bookings as $booking): ?>
                        <div class="booking-card">
                            <div class="booking-header">
                                <div class="booking-id">#<?php echo $booking['booking_id']; ?></div>
                                <span class="badge badge-<?php echo strtolower($booking['booking_status']); ?>">
                                    <?php echo ucfirst($booking['booking_status']); ?>
                                </span>
                            </div>
                            
                            <div class="booking-info">
                                <div class="info-item">
                                    <label>Hotel</label>
                                    <p><?php echo htmlspecialchars($booking['hotel_name']); ?></p>
                                </div>
                                <div class="info-item">
                                    <label>Location</label>
                                    <p><?php echo htmlspecialchars($booking['city']); ?></p>
                                </div>
                                <div class="info-item">
                                    <label>Room</label>
                                    <p><?php echo htmlspecialchars($booking['room_number']); ?> (<?php echo htmlspecialchars($booking['type_name']); ?>)</p>
                                </div>
                                <div class="info-item">
                                    <label>Check-in</label>
                                    <p><?php echo formatDate($booking['check_in_date'], 'M d, Y'); ?></p>
                                </div>
                                <div class="info-item">
                                    <label>Check-out</label>
                                    <p><?php echo formatDate($booking['check_out_date'], 'M d, Y'); ?></p>
                                </div>
                                <div class="info-item">
                                    <label>Guests</label>
                                    <p><?php echo $booking['num_guests']; ?> guest<?php echo $booking['num_guests'] > 1 ? 's' : ''; ?></p>
                                </div>
                            </div>
                            
                            <div class="booking-footer">
                                <div class="booking-price"><?php echo formatCurrency($booking['total_price']); ?></div>
                                <?php if (in_array($booking['booking_status'], ['pending', 'confirmed'])): ?>
                                    <a href="booking-cancel.php?id=<?php echo $booking['booking_id']; ?>" 
                                       class="btn btn-danger"
                                       onclick="return confirm('Are you sure you want to cancel this booking?')">
                                        Cancel Booking
                                    </a>
                                <?php else: ?>
                                    <span style="color: #666;">Booked on <?php echo formatDate($booking['booking_date'], 'M d, Y'); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🏨</div>
                    <h3>No Bookings Yet</h3>
                    <p>You haven't made any reservations. Start exploring hotels!</p>
                    <a href="search.php" class="btn" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; margin-top: 20px;">Search Hotels</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

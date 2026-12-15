<?php
require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('manager');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Get manager's hotel assignment
$stmt = $conn->prepare("SELECT h.*, u.full_name as manager_name 
                        FROM hotels h
                        LEFT JOIN users u ON h.manager_id = u.user_id
                        WHERE h.manager_id = ?
                        LIMIT 1");
$stmt->execute([$currentUser['user_id']]);
$hotel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$hotel) {
    $noHotel = true;
    $stats = [];
} else {
    $noHotel = false;
    
    // Get hotel statistics
    $stats = [];
    
    // Total rooms in hotel
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM rooms WHERE hotel_id = ?");
    $stmt->execute([$hotel['hotel_id']]);
    $stats['total_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Available rooms today
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM rooms 
                           WHERE hotel_id = ? AND status = 'available'");
    $stmt->execute([$hotel['hotel_id']]);
    $stats['available_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total bookings
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings b
                           JOIN rooms r ON b.room_id = r.room_id
                           WHERE r.hotel_id = ?");
    $stmt->execute([$hotel['hotel_id']]);
    $stats['total_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Active bookings (confirmed or pending)
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings b
                           JOIN rooms r ON b.room_id = r.room_id
                           WHERE r.hotel_id = ? 
                           AND b.booking_status IN ('pending', 'confirmed')");
    $stmt->execute([$hotel['hotel_id']]);
    $stats['active_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Recent bookings
    $stmt = $conn->prepare("SELECT b.*, u.full_name as customer_name, r.room_number, rt.type_name
                           FROM bookings b
                           LEFT JOIN users u ON b.customer_id = u.user_id
                           JOIN rooms r ON b.room_id = r.room_id
                           JOIN room_types rt ON r.room_type_id = rt.room_type_id
                           WHERE r.hotel_id = ?
                           ORDER BY b.booking_date DESC
                           LIMIT 10");
    $stmt->execute([$hotel['hotel_id']]);
    $recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Rooms by status
    $stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM rooms 
                           WHERE hotel_id = ?
                           GROUP BY status");
    $stmt->execute([$hotel['hotel_id']]);
    $roomsByStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard - Hotel Management System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }
        
        .header {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 1.8em;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
            border: none;
            cursor: pointer;
        }
        
        .btn-logout {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }
        
        .btn-logout:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(17, 153, 142, 0.3);
        }
        
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .nav-menu {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .nav-menu ul {
            list-style: none;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .nav-menu a {
            text-decoration: none;
            color: #11998e;
            font-weight: 600;
            padding: 10px 15px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .nav-menu a:hover {
            background: #11998e;
            color: white;
        }
        
        .nav-menu a.active {
            background: #11998e;
            color: white;
        }
        
        .alert {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .alert h2 {
            margin-bottom: 10px;
        }
        
        .hotel-info {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .hotel-info h2 {
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .hotel-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .hotel-detail-item {
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .hotel-detail-item strong {
            color: #666;
            font-size: 0.9em;
        }
        
        .hotel-detail-item p {
            color: #333;
            font-size: 1.1em;
            margin-top: 5px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .stat-icon {
            font-size: 3em;
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
        }
        
        .stat-icon.green {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }
        
        .stat-icon.blue {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        
        .stat-icon.orange {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .stat-icon.purple {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .stat-info h3 {
            font-size: 2em;
            color: #333;
            margin-bottom: 5px;
        }
        
        .stat-info p {
            color: #666;
            font-size: 0.9em;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }
        
        .card h2 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            text-align: left;
            padding: 10px;
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }
        
        .table td {
            padding: 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }
        
        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-confirmed {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .badge-completed {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        
        @media (max-width: 768px) {
            .hotel-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🏨 Manager Dashboard</h1>
            <div class="user-info">
                <span><?php echo htmlspecialchars($currentUser['full_name']); ?></span>
                <a href="../auth/logout.php" class="btn btn-logout">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
                <li><a href="rooms.php">Room Management</a></li>
                <li><a href="bookings.php">Bookings</a></li>
                <li><a href="hotel-info.php">Hotel Information</a></li>
                <li><a href="../index.php">← Back to Home</a></li>
            </ul>
        </div>
        
        <?php if ($noHotel): ?>
            <div class="alert">
                <h2>⚠️ No Hotel Assigned</h2>
                <p>You are not currently assigned to manage any hotel. Please contact the administrator to assign you to a hotel.</p>
            </div>
        <?php else: ?>
            <div class="hotel-info">
                <h2>Your Hotel: <?php echo htmlspecialchars($hotel['hotel_name']); ?></h2>
                <div class="hotel-details">
                    <div class="hotel-detail-item">
                        <strong>Location</strong>
                        <p><?php echo htmlspecialchars($hotel['city']); ?>, <?php echo htmlspecialchars($hotel['address']); ?></p>
                    </div>
                    <div class="hotel-detail-item">
                        <strong>Star Rating</strong>
                        <p><?php echo str_repeat('⭐', $hotel['star_rating']); ?></p>
                    </div>
                    <div class="hotel-detail-item">
                        <strong>Contact</strong>
                        <p><?php echo htmlspecialchars($hotel['phone']); ?></p>
                    </div>
                    <div class="hotel-detail-item">
                        <strong>Email</strong>
                        <p><?php echo htmlspecialchars($hotel['email']); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon green">🛏️</div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_rooms']; ?></h3>
                        <p>Total Rooms</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon blue">✅</div>
                    <div class="stat-info">
                        <h3><?php echo $stats['available_rooms']; ?></h3>
                        <p>Available Rooms</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon orange">📅</div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_bookings']; ?></h3>
                        <p>Total Bookings</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon purple">🔄</div>
                    <div class="stat-info">
                        <h3><?php echo $stats['active_bookings']; ?></h3>
                        <p>Active Bookings</p>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <h2>Recent Bookings</h2>
                <?php if (count($recentBookings) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Customer</th>
                                <th>Room</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentBookings as $booking): ?>
                                <tr>
                                    <td><strong>#<?php echo $booking['booking_id']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($booking['customer_name'] ?? $booking['customer_email']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['room_number']); ?> (<?php echo htmlspecialchars($booking['type_name']); ?>)</td>
                                    <td><?php echo formatDate($booking['check_in_date'], 'M d, Y'); ?></td>
                                    <td><?php echo formatDate($booking['check_out_date'], 'M d, Y'); ?></td>
                                    <td><?php echo formatCurrency($booking['total_price']); ?></td>
                                    <td><span class="badge badge-<?php echo strtolower($booking['booking_status']); ?>">
                                        <?php echo ucfirst($booking['booking_status']); ?>
                                    </span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No bookings yet.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

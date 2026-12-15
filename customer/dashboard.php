<?php
require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('customer');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Get customer's bookings
$stmt = $conn->prepare("SELECT b.*, h.hotel_name as hotel_name, h.city, 
                        r.room_number, rt.type_name, rt.max_occupancy
                        FROM bookings b
                        JOIN rooms r ON b.room_id = r.room_id
                        JOIN hotels h ON r.hotel_id = h.hotel_id
                        JOIN room_types rt ON r.room_type_id = rt.room_type_id
                        WHERE b.customer_id = ?
                        ORDER BY b.booking_date DESC
                        LIMIT 10");
$stmt->execute([$currentUser['user_id']]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats = [];

// Total bookings
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings WHERE customer_id = ?");
$stmt->execute([$currentUser['user_id']]);
$stats['total_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Active bookings
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings 
                        WHERE customer_id = ? AND booking_status IN ('pending', 'confirmed')");
$stmt->execute([$currentUser['user_id']]);
$stats['active_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Completed bookings
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings 
                        WHERE customer_id = ? AND booking_status = 'completed'");
$stmt->execute([$currentUser['user_id']]);
$stats['completed_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Upcoming bookings (check-in date in future)
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings 
                        WHERE customer_id = ? 
                        AND booking_status IN ('pending', 'confirmed')
                        AND check_in_date > CURDATE()");
$stmt->execute([$currentUser['user_id']]);
$stats['upcoming_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Get flash message
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - Hotel Management System</title>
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
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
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
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 172, 254, 0.3);
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
            padding: 5px 15px;
            font-size: 0.9em;
        }
        
        .btn-danger:hover {
            background: #c82333;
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
            color: #4facfe;
            font-weight: 600;
            padding: 10px 15px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .nav-menu a:hover {
            background: #4facfe;
            color: white;
        }
        
        .nav-menu a.active {
            background: #4facfe;
            color: white;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .welcome-banner {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .welcome-text h2 {
            color: #333;
            font-size: 2em;
            margin-bottom: 10px;
        }
        
        .welcome-text p {
            color: #666;
            font-size: 1.1em;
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
        
        .stat-icon.blue {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        
        .stat-icon.green {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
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
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state-icon {
            font-size: 4em;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            font-size: 1.5em;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>👤 My Dashboard</h1>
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
                <li><a href="search.php">Search Hotels</a></li>
                <li><a href="bookings.php">My Bookings</a></li>
                <li><a href="profile.php">My Profile</a></li>
                <li><a href="../index.php">← Back to Home</a></li>
            </ul>
        </div>
        
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
        <?php endif; ?>
        
        <div class="welcome-banner">
            <div class="welcome-text">
                <h2>Welcome back, <?php echo htmlspecialchars(explode(' ', $currentUser['full_name'])[0]); ?>! 👋</h2>
                <p>Ready to plan your next stay? Search for hotels and make reservations easily.</p>
            </div>
            <a href="search.php" class="btn btn-primary" style="font-size: 1.1em; padding: 15px 30px;">
                🔍 Search Hotels
            </a>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">📅</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_bookings']; ?></h3>
                    <p>Total Bookings</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon green">🔄</div>
                <div class="stat-info">
                    <h3><?php echo $stats['active_bookings']; ?></h3>
                    <p>Active Bookings</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon orange">⏰</div>
                <div class="stat-info">
                    <h3><?php echo $stats['upcoming_bookings']; ?></h3>
                    <p>Upcoming Stays</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon purple">✅</div>
                <div class="stat-info">
                    <h3><?php echo $stats['completed_bookings']; ?></h3>
                    <p>Completed</p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2>Recent Bookings</h2>
            <?php if (count($bookings) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Hotel</th>
                            <th>Room</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td><strong>#<?php echo $booking['booking_id']; ?></strong></td>
                                <td>
                                    <?php echo htmlspecialchars($booking['hotel_name']); ?><br>
                                    <small><?php echo htmlspecialchars($booking['city']); ?></small>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($booking['room_number']); ?><br>
                                    <small><?php echo htmlspecialchars($booking['type_name']); ?></small>
                                </td>
                                <td><?php echo formatDate($booking['check_in_date'], 'M d, Y'); ?></td>
                                <td><?php echo formatDate($booking['check_out_date'], 'M d, Y'); ?></td>
                                <td><?php echo formatCurrency($booking['total_price']); ?></td>
                                <td><span class="badge badge-<?php echo strtolower($booking['booking_status']); ?>">
                                    <?php echo ucfirst($booking['booking_status']); ?>
                                </span></td>
                                <td>
                                    <?php if (in_array($booking['booking_status'], ['pending', 'confirmed'])): ?>
                                        <a href="booking-cancel.php?id=<?php echo $booking['booking_id']; ?>" 
                                           class="btn btn-danger"
                                           onclick="return confirm('Are you sure you want to cancel this booking?')">Cancel</a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🏨</div>
                    <h3>No Bookings Yet</h3>
                    <p>Start exploring our hotels and make your first reservation!</p>
                    <a href="search.php" class="btn btn-primary">Search Hotels</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

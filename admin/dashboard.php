<?php
require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('admin');

$db = new Database();
$conn = $db->getConnection();

// Get statistics
$stats = [];

// Total users by role
$stmt = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$usersByRole = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stats['total_users'] = array_sum(array_column($usersByRole, 'count'));
$stats['users_by_role'] = $usersByRole;

// Total hotels
$stmt = $conn->query("SELECT COUNT(*) as count FROM hotels");
$stats['total_hotels'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total rooms
$stmt = $conn->query("SELECT COUNT(*) as count FROM rooms");
$stats['total_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total bookings
$stmt = $conn->query("SELECT COUNT(*) as count FROM bookings");
$stats['total_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Recent bookings
$stmt = $conn->query("SELECT b.*, u.full_name as customer_name, h.hotel_name as hotel_name 
                      FROM bookings b
                      LEFT JOIN users u ON b.customer_id = u.user_id
                      LEFT JOIN rooms r ON b.room_id = r.room_id
                      LEFT JOIN hotels h ON r.hotel_id = h.hotel_id
                      ORDER BY b.booking_date DESC
                      LIMIT 5");
$recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent activity logs
$stmt = $conn->query("SELECT a.*, u.username, u.full_name 
                      FROM activity_logs a
                      LEFT JOIN users u ON a.user_id = u.user_id
                      ORDER BY a.created_at DESC
                      LIMIT 10");
$recentActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Hotel Management System</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        
        .user-info span {
            font-size: 0.9em;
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
            color: #667eea;
            font-weight: 600;
            padding: 10px 15px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .nav-menu a:hover {
            background: #667eea;
            color: white;
        }
        
        .nav-menu a.active {
            background: #667eea;
            color: white;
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .stat-icon.green {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }
        
        .stat-icon.orange {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .stat-icon.purple {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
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
        
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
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
        
        .activity-item {
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-time {
            font-size: 0.85em;
            color: #999;
        }
        
        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🏨 Admin Dashboard</h1>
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
                <li><a href="users.php">User Management</a></li>
                <li><a href="hotels.php">Hotel Management</a></li>
                <li><a href="bookings.php">All Bookings</a></li>
                <li><a href="activity-logs.php">Activity Logs</a></li>
                <li><a href="../index.php">← Back to Home</a></li>
            </ul>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">👥</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_users']; ?></h3>
                    <p>Total Users</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon green">🏨</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_hotels']; ?></h3>
                    <p>Hotels</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon orange">🛏️</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_rooms']; ?></h3>
                    <p>Rooms</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon purple">📅</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_bookings']; ?></h3>
                    <p>Bookings</p>
                </div>
            </div>
        </div>
        
        <div class="content-grid">
            <div class="card">
                <h2>Recent Bookings</h2>
                <?php if (count($recentBookings) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Hotel</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentBookings as $booking): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($booking['customer_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($booking['hotel_name']); ?></td>
                                    <td><span class="badge badge-<?php echo strtolower($booking['status']); ?>">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No bookings yet.</p>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <h2>Recent Activity</h2>
                <?php if (count($recentActivity) > 0): ?>
                    <?php foreach ($recentActivity as $activity): ?>
                        <div class="activity-item">
                            <strong><?php echo htmlspecialchars($activity['full_name']); ?></strong>
                            - <?php echo htmlspecialchars($activity['description']); ?>
                            <div class="activity-time">
                                <?php echo formatDate($activity['created_at'], 'M d, Y H:i:s'); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No activity logged yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>

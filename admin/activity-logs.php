<?php
require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('admin');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 50;
$offset = ($page - 1) * $perPage;

// Get total count
$stmt = $conn->query("SELECT COUNT(*) as count FROM activity_logs");
$totalLogs = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
$totalPages = ceil($totalLogs / $perPage);

// Get logs
$stmt = $conn->prepare("SELECT a.*, u.username, u.full_name 
                        FROM activity_logs a
                        LEFT JOIN users u ON a.user_id = u.user_id
                        ORDER BY a.created_at DESC
                        LIMIT ? OFFSET ?");
$stmt->execute([$perPage, $offset]);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs - Admin Panel</title>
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
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            text-align: left;
            padding: 12px;
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #dee2e6;
        }
        
        .table td {
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .table tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }
        
        .badge-login {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-logout {
            background: #f8d7da;
            color: #721c24;
        }
        
        .badge-create {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .badge-update {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-delete {
            background: #f8d7da;
            color: #721c24;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }
        
        .pagination a,
        .pagination span {
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            color: #667eea;
            font-weight: 600;
        }
        
        .pagination a:hover {
            background: #667eea;
            color: white;
        }
        
        .pagination .current {
            background: #667eea;
            color: white;
        }
        
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
        }
        
        .btn-logout {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>📋 Activity Logs</h1>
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
                <li><a href="users.php">User Management</a></li>
                <li><a href="hotels.php">Hotel Management</a></li>
                <li><a href="bookings.php">All Bookings</a></li>
                <li><a href="activity-logs.php" class="active">Activity Logs</a></li>
                <li><a href="../index.php">← Back to Home</a></li>
            </ul>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2>All Activity Logs (<?php echo $totalLogs; ?>)</h2>
                <span>Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
            </div>
            
            <?php if (count($logs) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>IP Address</th>
                            <th>Date/Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo $log['log_id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($log['full_name'] ?? 'Unknown'); ?></strong><br>
                                    <small><?php echo htmlspecialchars($log['username'] ?? 'N/A'); ?></small>
                                </td>
                                <td><span class="badge badge-<?php echo strtolower(explode('_', $log['action'])[0]); ?>">
                                    <?php echo htmlspecialchars($log['action']); ?>
                                </span></td>
                                <td><?php echo htmlspecialchars($log['description']); ?></td>
                                <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                <td><?php echo formatDate($log['created_at'], 'M d, Y H:i:s'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=1">First</a>
                            <a href="?page=<?php echo $page - 1; ?>">Previous</a>
                        <?php endif; ?>
                        
                        <?php
                        $start = max(1, $page - 2);
                        $end = min($totalPages, $page + 2);
                        
                        for ($i = $start; $i <= $end; $i++):
                            if ($i == $page):
                        ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        <?php
                            endif;
                        endfor;
                        ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>">Next</a>
                            <a href="?page=<?php echo $totalPages; ?>">Last</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p>No activity logs found.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

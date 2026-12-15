<?php
require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('customer');

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Customer Panel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1400px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        .container { max-width: 800px; margin: 30px auto; padding: 0 20px; }
        .nav-menu { background: white; border-radius: 10px; padding: 20px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); }
        .nav-menu ul { list-style: none; display: flex; gap: 20px; flex-wrap: wrap; }
        .nav-menu a { text-decoration: none; color: #4facfe; font-weight: 600; padding: 10px 15px; border-radius: 5px; transition: all 0.3s; }
        .nav-menu a:hover, .nav-menu a.active { background: #4facfe; color: white; }
        .btn { padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block; }
        .btn-logout { background: rgba(255, 255, 255, 0.2); color: white; }
        .card { background: white; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); text-align: center; }
        h2 { color: #333; margin-bottom: 20px; }
        p { color: #666; line-height: 1.6; }
        .profile-icon { font-size: 5em; margin-bottom: 20px; }
        .profile-info { text-align: left; margin-top: 30px; }
        .info-item { padding: 15px; background: #f8f9fa; border-radius: 8px; margin-bottom: 15px; }
        .info-item label { display: block; color: #666; font-size: 0.9em; margin-bottom: 5px; }
        .info-item p { color: #333; font-size: 1.1em; font-weight: 500; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>👤 My Profile</h1>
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
                <li><a href="bookings.php">My Bookings</a></li>
                <li><a href="profile.php" class="active">My Profile</a></li>
                <li><a href="../index.php">← Back to Home</a></li>
            </ul>
        </div>
        
        <div class="card">
            <div class="profile-icon">👤</div>
            <h2><?php echo htmlspecialchars($currentUser['full_name']); ?></h2>
            <p style="color: #4facfe; font-weight: 600;">Customer Account</p>
            
            <div class="profile-info">
                <div class="info-item">
                    <label>Username</label>
                    <p><?php echo htmlspecialchars($currentUser['username']); ?></p>
                </div>
                <div class="info-item">
                    <label>Email</label>
                    <p><?php echo htmlspecialchars($currentUser['email']); ?></p>
                </div>
                <div class="info-item">
                    <label>Role</label>
                    <p><?php echo ucfirst($currentUser['role']); ?></p>
                </div>
            </div>
            
            <p style="margin-top: 30px; color: #999; font-size: 0.9em;">
                Profile editing feature coming soon!
            </p>
        </div>
    </div>
</body>
</html>

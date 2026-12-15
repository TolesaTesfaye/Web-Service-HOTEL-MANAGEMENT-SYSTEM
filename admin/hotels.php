<?php
require_once '../includes/functions.php';
requireRole('admin');

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Management - Admin Panel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1400px; margin: 0 auto; padding: 0 20px; }
        .container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .card { background: white; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); text-align: center; }
        h1 { font-size: 2em; margin-bottom: 20px; }
        p { color: #666; line-height: 1.6; }
        .btn { padding: 12px 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 8px; display: inline-block; margin-top: 20px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🏨 Hotel Management</h1>
        </div>
    </div>
    <div class="container">
        <div class="card">
            <h1>Coming Soon</h1>
            <p>Hotel management interface will be implemented in the next phase.</p>
            <a href="dashboard.php" class="btn">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>

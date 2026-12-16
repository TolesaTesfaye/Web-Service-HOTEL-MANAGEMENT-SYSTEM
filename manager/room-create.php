<?php
require_once '../includes/functions.php';
requireRole('manager');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Room - Manager Panel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1400px; margin: 0 auto; padding: 0 20px; }
        .container { max-width: 800px; margin: 30px auto; padding: 0 20px; }
        .card { background: white; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); text-align: center; }
        h1 { font-size: 2em; margin-bottom: 20px; }
        p { color: #666; line-height: 1.6; }
        .btn { padding: 12px 30px; background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white; text-decoration: none; border-radius: 8px; display: inline-block; margin-top: 20px; font-weight: 600; }
    </style>
    <script src="../assets/js/theme-toggle.js" defer></script>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>➕ Add New Room</h1>
        </div>
    </div>
    <div class="container">
        <div class="card">
            <h1>Coming Soon</h1>
            <p>Room creation interface will be added in a future update. Rooms are currently managed through the database.</p>
            <a href="rooms.php" class="btn">← Back to Rooms</a>
        </div>
    </div>
</body>
</html>

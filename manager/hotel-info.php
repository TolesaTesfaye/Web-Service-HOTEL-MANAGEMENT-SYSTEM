<?php
require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('manager');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Get manager's hotel with amenities
$stmt = $conn->prepare("SELECT h.* FROM hotels h WHERE h.manager_id = ? LIMIT 1");
$stmt->execute([$currentUser['user_id']]);
$hotel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$hotel) {
    header('Location: dashboard.php');
    exit();
}

// Get hotel amenities
$stmt = $conn->prepare("SELECT a.* FROM amenities a
                        JOIN hotel_amenities ha ON a.amenity_id = ha.amenity_id
                        WHERE ha.hotel_id = ?");
$stmt->execute([$hotel['hotel_id']]);
$amenities = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Information - Manager Panel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1400px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        .container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .nav-menu { background: white; border-radius: 10px; padding: 20px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); }
        .nav-menu ul { list-style: none; display: flex; gap: 20px; flex-wrap: wrap; }
        .nav-menu a { text-decoration: none; color: #11998e; font-weight: 600; padding: 10px 15px; border-radius: 5px; transition: all 0.3s; }
        .nav-menu a:hover, .nav-menu a.active { background: #11998e; color: white; }
        .btn { padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block; }
        .btn-logout { background: rgba(255, 255, 255, 0.2); color: white; }
        .card { background: white; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); margin-bottom: 20px; }
        .card h2 { color: #333; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .info-item { padding: 15px; background: #f8f9fa; border-radius: 8px; }
        .info-item label { display: block; color: #666; font-size: 0.9em; margin-bottom: 5px; }
        .info-item p { color: #333; font-size: 1.1em; font-weight: 500; }
        .amenities-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; }
        .amenity-item { padding: 15px; background: #e8f5e9; border-radius: 8px; text-align: center; }
        .amenity-item span { font-size: 2em; display: block; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🏨 Hotel Information</h1>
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
                <li><a href="rooms.php">Room Management</a></li>
                <li><a href="bookings.php">Bookings</a></li>
                <li><a href="hotel-info.php" class="active">Hotel Information</a></li>
                <li><a href="../index.php">← Back to Home</a></li>
            </ul>
        </div>
        
        <div class="card">
            <h2><?php echo htmlspecialchars($hotel['hotel_name']); ?></h2>
            <div class="info-grid">
                <div class="info-item">
                    <label>Location</label>
                    <p><?php echo htmlspecialchars($hotel['city']); ?>, Ethiopia</p>
                </div>
                <div class="info-item">
                    <label>Address</label>
                    <p><?php echo htmlspecialchars($hotel['address']); ?></p>
                </div>
                <div class="info-item">
                    <label>Star Rating</label>
                    <p><?php echo str_repeat('⭐', $hotel['star_rating']); ?></p>
                </div>
                <div class="info-item">
                    <label>Phone</label>
                    <p><?php echo htmlspecialchars($hotel['phone']); ?></p>
                </div>
                <div class="info-item">
                    <label>Email</label>
                    <p><?php echo htmlspecialchars($hotel['email']); ?></p>
                </div>
                <div class="info-item">
                    <label>Website</label>
                    <p><?php echo htmlspecialchars($hotel['website'] ?? 'N/A'); ?></p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2>Description</h2>
            <p style="line-height: 1.6; color: #666;">
                <?php echo nl2br(htmlspecialchars($hotel['description'])); ?>
            </p>
        </div>
        
        <?php if (count($amenities) > 0): ?>
        <div class="card">
            <h2>Hotel Amenities (<?php echo count($amenities); ?>)</h2>
            <div class="amenities-list">
                <?php foreach ($amenities as $amenity): ?>
                    <div class="amenity-item">
                        <span><?php echo htmlspecialchars($amenity['icon']); ?></span>
                        <strong><?php echo htmlspecialchars($amenity['amenity_name']); ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>

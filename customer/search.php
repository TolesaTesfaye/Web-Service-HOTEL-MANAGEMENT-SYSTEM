<?php
require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('customer');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Get search parameters
$city = isset($_GET['city']) ? sanitizeInput($_GET['city']) : '';
$checkIn = isset($_GET['check_in']) ? $_GET['check_in'] : '';
$checkOut = isset($_GET['check_out']) ? $_GET['check_out'] : '';
$guests = isset($_GET['guests']) ? (int)$_GET['guests'] : 1;

// Get all cities for dropdown
$stmt = $conn->query("SELECT DISTINCT city FROM hotels ORDER BY city");
$cities = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Search hotels
$hotels = [];
$searchPerformed = false;

if (!empty($city) && !empty($checkIn) && !empty($checkOut)) {
    $searchPerformed = true;
    
    // Validate dates
    if (strtotime($checkIn) >= strtotime($checkOut)) {
        $error = 'Check-out date must be after check-in date';
    } elseif (strtotime($checkIn) < strtotime(date('Y-m-d'))) {
        $error = 'Check-in date cannot be in the past';
    } else {
        // Get hotels with available rooms
        $stmt = $conn->prepare("
            SELECT DISTINCT h.*, 
                   COUNT(DISTINCT r.room_id) as available_rooms,
                   MIN(r.price_per_night) as min_price
            FROM hotels h
            JOIN rooms r ON h.hotel_id = r.hotel_id
            WHERE h.city = ? 
            AND r.status = 'available'
            AND r.capacity >= ?
            AND r.room_id NOT IN (
                SELECT room_id FROM bookings 
                WHERE booking_status IN ('pending', 'confirmed')
                AND (
                    (check_in_date <= ? AND check_out_date > ?)
                    OR (check_in_date < ? AND check_out_date >= ?)
                    OR (check_in_date >= ? AND check_out_date <= ?)
                )
            )
            GROUP BY h.hotel_id
            ORDER BY h.star_rating DESC, h.hotel_name
        ");
        $stmt->execute([
            $city, $guests,
            $checkIn, $checkIn,
            $checkOut, $checkOut,
            $checkIn, $checkOut
        ]);
        $hotels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Hotels - Customer Panel</title>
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
        
        .nav-menu a:hover, .nav-menu a.active {
            background: #4facfe;
            color: white;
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
        
        .btn-primary {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
            font-size: 1em;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 172, 254, 0.3);
        }
        
        .search-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .search-card h2 {
            color: #333;
            margin-bottom: 20px;
        }
        
        .search-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #666;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #4facfe;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }
        
        .results-header {
            margin-bottom: 20px;
        }
        
        .results-header h2 {
            color: #333;
        }
        
        .hotel-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .hotel-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s;
        }
        
        .hotel-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        .hotel-card h3 {
            color: #333;
            margin-bottom: 10px;
            font-size: 1.3em;
        }
        
        .hotel-location {
            color: #666;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .hotel-rating {
            color: #ffc107;
            font-size: 1.2em;
            margin-bottom: 15px;
        }
        
        .hotel-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
        }
        
        .hotel-price {
            color: #333;
        }
        
        .hotel-price .amount {
            font-size: 1.5em;
            font-weight: bold;
            color: #4facfe;
        }
        
        .hotel-price .label {
            font-size: 0.9em;
            color: #666;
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
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🔍 Search Hotels</h1>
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
                <li><a href="search.php" class="active">Search Hotels</a></li>
                <li><a href="bookings.php">My Bookings</a></li>
                <li><a href="profile.php">My Profile</a></li>
                <li><a href="../index.php">← Back to Home</a></li>
            </ul>
        </div>
        
        <div class="search-card">
            <h2>Find Your Perfect Stay</h2>
            <form method="GET" action="" class="search-form">
                <div class="form-group">
                    <label for="city">City <span style="color: #e74c3c;">*</span></label>
                    <select id="city" name="city" required>
                        <option value="">Select City</option>
                        <?php foreach ($cities as $cityOption): ?>
                            <option value="<?php echo htmlspecialchars($cityOption); ?>" 
                                    <?php echo $city === $cityOption ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cityOption); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="check_in">Check-in <span style="color: #e74c3c;">*</span></label>
                    <input type="date" id="check_in" name="check_in" required
                           value="<?php echo htmlspecialchars($checkIn); ?>"
                           min="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="check_out">Check-out <span style="color: #e74c3c;">*</span></label>
                    <input type="date" id="check_out" name="check_out" required
                           value="<?php echo htmlspecialchars($checkOut); ?>"
                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                </div>
                
                <div class="form-group">
                    <label for="guests">Guests</label>
                    <input type="number" id="guests" name="guests" min="1" max="10" 
                           value="<?php echo $guests; ?>">
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">
                        🔍 Search
                    </button>
                </div>
            </form>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($searchPerformed && !isset($error)): ?>
            <div class="results-header">
                <h2><?php echo count($hotels); ?> Hotels Found in <?php echo htmlspecialchars($city); ?></h2>
                <p>For <?php echo formatDate($checkIn, 'M d'); ?> - <?php echo formatDate($checkOut, 'M d, Y'); ?> 
                   · <?php echo $guests; ?> guest<?php echo $guests > 1 ? 's' : ''; ?></p>
            </div>
            
            <?php if (count($hotels) > 0): ?>
                <div class="hotel-grid">
                    <?php foreach ($hotels as $hotel): ?>
                        <div class="hotel-card">
                            <h3><?php echo htmlspecialchars($hotel['hotel_name']); ?></h3>
                            <div class="hotel-location">
                                📍 <?php echo htmlspecialchars($hotel['city']); ?>, <?php echo htmlspecialchars($hotel['address']); ?>
                            </div>
                            <div class="hotel-rating">
                                <?php echo str_repeat('⭐', $hotel['star_rating']); ?>
                            </div>
                            <p style="color: #666; margin-bottom: 15px;">
                                <?php echo substr(htmlspecialchars($hotel['description']), 0, 150); ?>...
                            </p>
                            <div class="hotel-info">
                                <div class="hotel-price">
                                    <div class="amount"><?php echo formatCurrency($hotel['min_price']); ?></div>
                                    <div class="label">per night · <?php echo $hotel['available_rooms']; ?> rooms available</div>
                                </div>
                                <a href="hotel-details.php?id=<?php echo $hotel['hotel_id']; ?>&check_in=<?php echo $checkIn; ?>&check_out=<?php echo $checkOut; ?>&guests=<?php echo $guests; ?>" 
                                   class="btn btn-primary">View Rooms</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">😔</div>
                    <h3>No Hotels Found</h3>
                    <p>No hotels with available rooms for your dates in <?php echo htmlspecialchars($city); ?>. Try different dates or another city.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>

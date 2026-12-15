<?php
/**
 * HMS Customer Hotel Details Page
 * Premium design inspired by modern hotel booking platforms
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';

// Check if user is logged in (optional for viewing)
$isLoggedIn = isLoggedIn();
$currentUser = $isLoggedIn ? getCurrentUser() : null;

$db = new Database();
$conn = $db->getConnection();

// Get hotel ID and search parameters
$hotelId = $_GET['id'] ?? 0;
$checkIn = $_GET['check_in'] ?? '';
$checkOut = $_GET['check_out'] ?? '';
$guests = $_GET['guests'] ?? 1;

// Validate dates
$checkInDate = $checkIn ? new DateTime($checkIn) : null;
$checkOutDate = $checkOut ? new DateTime($checkOut) : null;
$nights = ($checkInDate && $checkOutDate) ? $checkInDate->diff($checkOutDate)->days : 1;

// Get hotel details
$stmt = $conn->prepare("SELECT * FROM hotels WHERE hotel_id = ? AND status = 'active'");
$stmt->execute([$hotelId]);
$hotel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$hotel) {
    header('Location: search.php');
    exit;
}

// Get hotel amenities
$stmt = $conn->prepare("SELECT a.* 
                        FROM amenities a
                        JOIN hotel_amenities ha ON a.amenity_id = ha.amenity_id
                        WHERE ha.hotel_id = ?
                        ORDER BY a.amenity_name");
$stmt->execute([$hotelId]);
$amenities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available rooms with their types
$stmt = $conn->prepare("SELECT r.*, rt.type_name, rt.description as type_description, rt.max_occupancy
                        FROM rooms r
                        JOIN room_types rt ON r.room_type_id = rt.room_type_id
                        WHERE r.hotel_id = ? AND r.status = 'available'
                        ORDER BY r.price_per_night ASC");
$stmt->execute([$hotelId]);
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group rooms by type
$roomsByType = [];
foreach ($rooms as $room) {
    $typeId = $room['room_type_id'];
    if (!isset($roomsByType[$typeId])) {
        $roomsByType[$typeId] = [
            'info' => $room,
            'available_count' => 0,
            'rooms' => []
        ];
    }
    $roomsByType[$typeId]['available_count']++;
    $roomsByType[$typeId]['rooms'][] = $room;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($hotel['hotel_name']); ?> - HMS</title>
    
    <!-- Design System CSS -->
    <link rel="stylesheet" href="../assets/css/design-system/reset.css">
    <link rel="stylesheet" href="../assets/css/design-system/tokens.css">
    <link rel="stylesheet" href="../assets/css/design-system/utilities.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f5f5f5;
            overflow-x: hidden;
        }

        /* Main Layout */
        .app-container {
            display: grid;
            grid-template-columns: 320px 1fr;
            min-height: 100vh;
            max-width: 1600px;
            margin: 0 auto;
            background: white;
            box-shadow: 0 0 60px rgba(0, 0, 0, 0.1);
        }

        /* Left Sidebar */
        .sidebar {
            background: white;
            padding: 2rem;
            border-right: 1px solid #e5e7eb;
            overflow-y: auto;
            position: sticky;
            top: 0;
            height: 100vh;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid #e5e7eb;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #14243A, #1a3a5a);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.25rem;
        }

        .user-info h3 {
            font-size: 0.95rem;
            color: #6b7280;
            margin-bottom: 0.25rem;
        }

        .user-name {
            font-size: 1.125rem;
            font-weight: 700;
            color: #111827;
        }

        .edit-profile-btn {
            padding: 0.5rem 1rem;
            border: 2px solid #14243A;
            border-radius: 8px;
            background: white;
            color: #14243A;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 1.5rem;
            width: 100%;
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .edit-profile-btn:hover {
            background: #14243A;
            color: white;
        }

        .search-box {
            position: relative;
            margin-bottom: 2rem;
        }

        .search-box input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.95rem;
        }

        .search-icon {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }

        .filter-tabs {
            display: flex;
            gap: 0.75rem;
            margin-bottom: 2rem;
        }

        .filter-tab {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            background: white;
            border: 2px solid #e5e7eb;
            color: #6b7280;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s;
        }

        .filter-tab.active {
            background: #14243A;
            color: white;
            border-color: #14243A;
        }

        .hotels-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .hotel-card-small {
            border-radius: 12px;
            overflow: hidden;
            cursor: pointer;
            transition: transform 0.2s;
            border: 2px solid #e5e7eb;
        }

        .hotel-card-small:hover {
            transform: translateY(-2px);
            border-color: #C9A45C;
        }

        .hotel-card-small.active {
            border-color: #C9A45C;
            box-shadow: 0 4px 12px rgba(201, 164, 92, 0.2);
        }

        .hotel-card-img {
            width: 100%;
            height: 180px;
            background: linear-gradient(135deg, #14243A 0%, #1a3a5a 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
        }

        .hotel-card-info {
            padding: 1rem;
        }

        .hotel-card-name {
            font-size: 1.125rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 0.5rem;
        }

        .hotel-card-location {
            font-size: 0.875rem;
            color: #6b7280;
            margin-bottom: 0.5rem;
        }

        .hotel-card-rooms {
            font-size: 0.875rem;
            color: #9ca3af;
        }

        /* Main Content */
        .main-content {
            position: relative;
            overflow: hidden;
        }

        /* Hero Section */
        .hero-section {
            position: relative;
            height: 70vh;
            background: linear-gradient(135deg, #14243A 0%, #1a3a5a 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .hero-bg {
            position: absolute;
            inset: 0;
            font-size: 25rem;
            opacity: 0.1;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            text-align: center;
            padding: 2rem;
        }

        .hero-nav {
            position: absolute;
            top: 2rem;
            right: 2rem;
            display: flex;
            gap: 1rem;
            z-index: 10;
        }

        .hero-nav-item {
            padding: 0.75rem 1.5rem;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border-radius: 8px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
        }

        .hero-nav-item:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .hotel-rating {
            display: flex;
            gap: 0.25rem;
            justify-content: center;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .hero-title {
            font-size: 4rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .hero-price {
            display: inline-block;
            padding: 0.75rem 2rem;
            background: white;
            color: #14243A;
            border-radius: 25px;
            font-weight: 700;
            font-size: 1.25rem;
        }

        .hero-actions {
            position: absolute;
            bottom: 2rem;
            right: 2rem;
            display: flex;
            gap: 1rem;
        }

        .hero-action-btn {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: white;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.2s;
        }

        .hero-action-btn:hover {
            transform: scale(1.1);
        }

        /* Content Area */
        .content-area {
            padding: 3rem;
            background: white;
        }

        .tabs-nav {
            display: flex;
            gap: 1rem;
            margin-bottom: 3rem;
            border-bottom: 2px solid #e5e7eb;
        }

        .tab-btn {
            padding: 1rem 2rem;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            color: #6b7280;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.2s;
        }

        .tab-btn.active {
            color: #14243A;
            border-bottom-color: #14243A;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Description Section */
        .description-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
        }

        .description-text {
            color: #6b7280;
            line-height: 1.8;
            margin-bottom: 2rem;
        }

        .map-preview {
            background: #f3f4f6;
            border-radius: 12px;
            height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
            font-size: 1rem;
        }

        /* Rooms Section */
        .rooms-grid {
            display: grid;
            gap: 2rem;
        }

        .room-category {
            border: 2px solid #e5e7eb;
            border-radius: 16px;
            padding: 2rem;
            transition: all 0.2s;
        }

        .room-category:hover {
            border-color: #C9A45C;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .room-category-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .room-category-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #111827;
        }

        .room-features {
            display: flex;
            gap: 2rem;
            margin-bottom: 2rem;
            font-size: 0.95rem;
            color: #6b7280;
        }

        .room-feature {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .room-options {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .room-option {
            display: grid;
            grid-template-columns: 150px 1fr auto auto;
            gap: 2rem;
            align-items: center;
            padding: 1.5rem;
            background: #f9fafb;
            border-radius: 12px;
        }

        .room-thumb {
            width: 150px;
            height: 100px;
            border-radius: 8px;
            background: linear-gradient(135deg, #14243A 0%, #1a3a5a 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
        }

        .room-option-name {
            font-weight: 600;
            color: #111827;
        }

        .room-option-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: #111827;
        }

        .book-room-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #C9A45C;
            border: none;
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.25rem;
            transition: transform 0.2s;
        }

        .book-room-btn:hover {
            transform: scale(1.1);
            background: #b8935a;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .app-container {
                grid-template-columns: 280px 1fr;
            }
        }

        @media (max-width: 968px) {
            .app-container {
                grid-template-columns: 1fr;
            }

            .sidebar {
                position: static;
                height: auto;
                border-right: none;
                border-bottom: 1px solid #e5e7eb;
            }

            .hero-title {
                font-size: 2.5rem;
            }

            .description-grid {
                grid-template-columns: 1fr;
            }

            .room-option {
                grid-template-columns: 1fr;
                text-align: center;
            }
        }
    </style>
</head>
<body>

    <div class="app-container">
        
        <!-- Left Sidebar -->
        <aside class="sidebar">
            <div class="user-profile">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($currentUser['full_name'] ?? 'G', 0, 1)); ?>
                </div>
                <div class="user-info">
                    <h3>Welcome Back</h3>
                    <div class="user-name"><?php echo htmlspecialchars($currentUser['full_name'] ?? 'Guest'); ?></div>
                </div>
            </div>

            <?php if ($isLoggedIn && $currentUser['role'] === 'customer'): ?>
                <a href="profile.php" class="edit-profile-btn">Edit Profile</a>
            <?php endif; ?>

            <div class="search-box">
                <svg class="search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>
                <input type="text" placeholder="Search Hotels..." id="hotelSearch">
            </div>

            <div class="filter-tabs">
                <button class="filter-tab active">Near You</button>
                <button class="filter-tab">Trending</button>
                <button class="filter-tab">Stars Hotel</button>
            </div>

            <div class="hotels-list">
                <?php 
                $stmt = $conn->prepare("SELECT h.*, COUNT(DISTINCT r.room_id) as total_rooms
                                       FROM hotels h
                                       LEFT JOIN rooms r ON h.hotel_id = r.hotel_id
                                       WHERE h.status = 'active' AND h.city = ?
                                       GROUP BY h.hotel_id
                                       LIMIT 5");
                $stmt->execute([$hotel['city']]);
                $nearbyHotels = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($nearbyHotels as $nearbyHotel):
                ?>
                    <div class="hotel-card-small <?php echo $nearbyHotel['hotel_id'] == $hotelId ? 'active' : ''; ?>" 
                         onclick="location.href='hotel-details.php?id=<?php echo $nearbyHotel['hotel_id']; ?>&check_in=<?php echo urlencode($checkIn); ?>&check_out=<?php echo urlencode($checkOut); ?>&guests=<?php echo urlencode($guests); ?>'">
                        <div class="hotel-card-img">🏨</div>
                        <div class="hotel-card-info">
                            <div class="hotel-card-name"><?php echo htmlspecialchars($nearbyHotel['hotel_name']); ?></div>
                            <div class="hotel-card-location"><?php echo htmlspecialchars($nearbyHotel['city']); ?>, <?php echo htmlspecialchars($nearbyHotel['country']); ?></div>
                            <div class="hotel-card-rooms"><?php echo $nearbyHotel['total_rooms']; ?> Rooms</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            
            <section class="hero-section">
                <div class="hero-bg">🏨</div>
                
                <div class="hero-nav">
                    <?php if ($isLoggedIn): ?>
                        <a href="bookings.php" class="hero-nav-item">My Bookings</a>
                        <a href="index.php" class="hero-nav-item">Home</a>
                    <?php else: ?>
                        <a href="../auth/login.php" class="hero-nav-item">Sign In</a>
                    <?php endif; ?>
                </div>

                <div class="hero-content">
                    <div class="hotel-rating">
                        <?php for ($i = 0; $i < $hotel['star_rating']; $i++): ?>
                            <span>⭐</span>
                        <?php endfor; ?>
                    </div>
                    <h1 class="hero-title"><?php echo htmlspecialchars($hotel['hotel_name']); ?></h1>
                    <?php if (count($rooms) > 0): 
                        $minPrice = min(array_column($rooms, 'price_per_night'));
                    ?>
                        <div class="hero-price">
                            Start from <?php echo formatCurrency($minPrice); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="hero-actions">
                    <button class="hero-action-btn" onclick="window.history.back()">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m15 18-6-6 6-6"/>
                        </svg>
                    </button>
                    <button class="hero-action-btn" onclick="window.print()">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 6 2 18 2 18 9"></polyline>
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                            <rect x="6" y="14" width="12" height="8"></rect>
                        </svg>
                    </button>
                    <button class="hero-action-btn" onclick="document.documentElement.requestFullscreen()">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"></path>
                        </svg>
                    </button>
                </div>
            </section>

            <div class="content-area">
                
                <div class="tabs-nav">
                    <button class="tab-btn active" onclick="switchTab(event, 'about')">About</button>
                    <button class="tab-btn" onclick="switchTab(event, 'facilities')">Facilities</button>
                    <button class="tab-btn" onclick="switchTab(event, 'rooms')">Rooms</button>
                    <button class="tab-btn" onclick="switchTab(event, 'location')">Location</button>
                </div>

                <div id="about" class="tab-content active">
                    <h2 style="font-size: 2rem; font-weight: 700; margin-bottom: 2rem;">Description</h2>
                    <div class="description-grid">
                        <div>
                            <p class="description-text">
                                <?php echo nl2br(htmlspecialchars($hotel['description'])); ?>
                            </p>
                            <p class="description-text">
                                <strong>Address:</strong><br>
                                <?php echo htmlspecialchars($hotel['address']); ?><br>
                                <?php echo htmlspecialchars($hotel['city']); ?>, <?php echo htmlspecialchars($hotel['country']); ?>
                            </p>
                            <p class="description-text">
                                <strong>Contact:</strong><br>
                                📧 <?php echo htmlspecialchars($hotel['email']); ?><br>
                                📞 <?php echo htmlspecialchars($hotel['phone']); ?>
                            </p>
                        </div>
                        <div>
                            <div class="map-preview">
                                <div style="text-align: center;">
                                    <svg width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                        <circle cx="12" cy="10" r="3"></circle>
                                    </svg>
                                    <p style="margin-top: 1rem;">View on Map</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="facilities" class="tab-content">
                    <h2 style="font-size: 2rem; font-weight: 700; margin-bottom: 2rem;">Hotel Amenities</h2>
                    <?php if (count($amenities) > 0): ?>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1.5rem;">
                            <?php foreach ($amenities as $amenity): ?>
                                <div style="display: flex; align-items: center; gap: 1rem; padding: 1rem; background: #f9fafb; border-radius: 8px;">
                                    <span style="font-size: 2rem;"><?php echo htmlspecialchars($amenity['icon']); ?></span>
                                    <span style="font-weight: 600; color: #111827;"><?php echo htmlspecialchars($amenity['amenity_name']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="color: #6b7280;">No amenities information available.</p>
                    <?php endif; ?>
                </div>

                <div id="rooms" class="tab-content">
                    <h2 style="font-size: 2rem; font-weight: 700; margin-bottom: 2rem;">Available Rooms</h2>
                    
                    <?php if (count($roomsByType) > 0): ?>
                        <div class="rooms-grid">
                            <?php foreach ($roomsByType as $typeId => $roomGroup): 
                                $roomInfo = $roomGroup['info'];
                            ?>
                                <div class="room-category">
                                    <div class="room-category-header">
                                        <h3 class="room-category-title"><?php echo htmlspecialchars($roomInfo['type_name']); ?></h3>
                                    </div>

                                    <div class="room-features">
                                        <div class="room-feature">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                                <circle cx="9" cy="7" r="4"></circle>
                                            </svg>
                                            <span><?php echo $roomInfo['max_occupancy']; ?> Guests</span>
                                        </div>
                                        <div class="room-feature">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <circle cx="12" cy="12" r="10"></circle>
                                                <polyline points="12 6 12 12 16 14"></polyline>
                                            </svg>
                                            <span>Breakfast</span>
                                        </div>
                                    </div>

                                    <div class="room-options">
                                        <?php foreach ($roomGroup['rooms'] as $room): ?>
                                            <div class="room-option">
                                                <div class="room-thumb">🛏️</div>
                                                <div class="room-option-name">
                                                    Room <?php echo htmlspecialchars($room['room_number']); ?>
                                                </div>
                                                <div class="room-option-price">
                                                    <?php echo formatCurrency($room['price_per_night']); ?>
                                                </div>
                                                <?php if ($isLoggedIn && $currentUser['role'] === 'customer'): ?>
                                                    <button class="book-room-btn" onclick="location.href='booking.php?hotel_id=<?php echo $hotelId; ?>&room_id=<?php echo $room['room_id']; ?>&check_in=<?php echo urlencode($checkIn); ?>&check_out=<?php echo urlencode($checkOut); ?>&guests=<?php echo urlencode($guests); ?>'">
                                                        +
                                                    </button>
                                                <?php else: ?>
                                                    <button class="book-room-btn" onclick="location.href='../auth/login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>'">
                                                        +
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="color: #6b7280; text-align: center; padding: 3rem;">No rooms available at this time.</p>
                    <?php endif; ?>
                </div>

                <div id="location" class="tab-content">
                    <h2 style="font-size: 2rem; font-weight: 700; margin-bottom: 2rem;">Location</h2>
                    <div style="background: #f3f4f6; border-radius: 12px; height: 400px; display: flex; align-items: center; justify-content: center; color: #9ca3af;">
                        <div style="text-align: center;">
                            <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <p style="margin-top: 1rem; font-size: 1.125rem; font-weight: 600;">
                                <?php echo htmlspecialchars($hotel['address']); ?><br>
                                <?php echo htmlspecialchars($hotel['city']); ?>, <?php echo htmlspecialchars($hotel['country']); ?>
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </main>

    </div>

    <script>
        function switchTab(evt, tabName) {
            const tabContent = document.getElementsByClassName('tab-content');
            for (let i = 0; i < tabContent.length; i++) {
                tabContent[i].classList.remove('active');
            }

            const tabButtons = document.getElementsByClassName('tab-btn');
            for (let i = 0; i < tabButtons.length; i++) {
                tabButtons[i].classList.remove('active');
            }

            document.getElementById(tabName).classList.add('active');
            evt.currentTarget.classList.add('active');
        }

        document.getElementById('hotelSearch').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const hotelCards = document.querySelectorAll('.hotel-card-small');
            
            hotelCards.forEach(card => {
                const hotelName = card.querySelector('.hotel-card-name').textContent.toLowerCase();
                const hotelLocation = card.querySelector('.hotel-card-location').textContent.toLowerCase();
                
                if (hotelName.includes(searchTerm) || hotelLocation.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    </script>

</body>
</html>

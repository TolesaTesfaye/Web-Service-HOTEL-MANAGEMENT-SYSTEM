<?php
/**
 * LUXESTAY Customer Landing Page
 * Premium hotel search and booking experience
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';

// Check if user is logged in (optional for landing page)
$isLoggedIn = isLoggedIn();
$currentUser = $isLoggedIn ? getCurrentUser() : null;

$db = new Database();
$conn = $db->getConnection();

// Get all cities for search
$stmt = $conn->query("SELECT DISTINCT city FROM hotels WHERE status = 'active' ORDER BY city");
$cities = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Get featured hotels (top rated)
$stmt = $conn->query("SELECT h.*, COUNT(DISTINCT r.room_id) as total_rooms, MIN(r.price_per_night) as starting_price
                      FROM hotels h
                      LEFT JOIN rooms r ON h.hotel_id = r.hotel_id
                      WHERE h.status = 'active'
                      GROUP BY h.hotel_id
                      ORDER BY h.star_rating DESC
                      LIMIT 6");
$featuredHotels = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total statistics
$stmt = $conn->query("SELECT COUNT(*) as count FROM hotels WHERE status = 'active'");
$totalHotels = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $conn->query("SELECT COUNT(DISTINCT city) as count FROM hotels WHERE status = 'active'");
$totalCities = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE booking_status = 'completed'");
$totalBookings = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Discover and book premium hotels with HMS. Your gateway to luxury accommodations worldwide.">
    <title>HMS - Premium Hotel Booking Experience</title>
    
    <!-- Design System CSS -->
    <link rel="stylesheet" href="../assets/css/design-system/reset.css">
    <link rel="stylesheet" href="../assets/css/design-system/tokens.css">
    <link rel="stylesheet" href="../assets/css/design-system/utilities.css">
    
    <!-- Component CSS -->
    <link rel="stylesheet" href="../assets/css/components/buttons.css">
    <link rel="stylesheet" href="../assets/css/components/cards.css">
    <link rel="stylesheet" href="../assets/css/components/forms.css">
    <link rel="stylesheet" href="../assets/css/components/badges.css">
    
    <style>
        /* Customer Landing Page Styles */
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg-primary);
        }

        /* Navigation */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(20, 36, 58, 0.95);
            backdrop-filter: blur(10px);
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .navbar-container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
        }

        .navbar-logo {
            font-size: 2rem;
        }

        .navbar-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--gold-accent);
            letter-spacing: 0.5px;
        }

        .navbar-menu {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .navbar-link {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .navbar-link:hover {
            color: var(--gold-accent);
        }

        /* Hero Section */
        .hero {
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary-navy) 0%, #1a3a5a 50%, var(--primary-navy) 100%);
            overflow: hidden;
            padding-top: 80px;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(201, 164, 92, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(201, 164, 92, 0.1) 0%, transparent 50%);
            pointer-events: none;
        }

        .hero-container {
            position: relative;
            z-index: 1;
            max-width: 1280px;
            margin: 0 auto;
            padding: 2rem;
            text-align: center;
        }

        .hero-title {
            font-size: 4rem;
            font-weight: 700;
            color: white;
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }

        .hero-title .accent {
            color: var(--gold-accent);
        }

        .hero-subtitle {
            font-size: 1.5rem;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 3rem;
            line-height: 1.6;
        }

        /* Search Box */
        .search-box {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 1000px;
            margin: 0 auto;
        }

        .search-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            align-items: end;
        }

        .search-field {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .search-label {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.875rem;
        }

        .search-input {
            padding: 0.875rem 1rem;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--gold-accent);
            box-shadow: 0 0 0 3px rgba(201, 164, 92, 0.1);
        }

        .search-button {
            padding: 0.875rem 2rem;
            background: linear-gradient(135deg, var(--primary-navy) 0%, #1a3a5a 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .search-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(20, 36, 58, 0.3);
        }

        /* Stats Section */
        .stats {
            background: white;
            padding: 4rem 2rem;
        }

        .stats-container {
            max-width: 1280px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 3rem;
            text-align: center;
        }

        .stat-item {
            padding: 2rem;
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            color: var(--gold-accent);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 1rem;
            color: var(--text-secondary);
            font-weight: 500;
        }

        /* Featured Hotels Section */
        .featured {
            padding: 5rem 2rem;
            background: var(--bg-primary);
        }

        .featured-container {
            max-width: 1280px;
            margin: 0 auto;
        }

        .section-header {
            text-align: center;
            margin-bottom: 4rem;
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1rem;
        }

        .section-subtitle {
            font-size: 1.125rem;
            color: var(--text-secondary);
        }

        .hotels-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }

        .hotel-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
            cursor: pointer;
        }

        .hotel-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
        }

        .hotel-image {
            width: 100%;
            height: 220px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
        }

        .hotel-content {
            padding: 1.5rem;
        }

        .hotel-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }

        .hotel-name {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .hotel-location {
            font-size: 0.875rem;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .hotel-rating {
            color: var(--gold-accent);
            font-size: 1rem;
        }

        .hotel-price {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .price-label {
            font-size: 0.875rem;
            color: var(--text-secondary);
        }

        .price-amount {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-navy);
        }

        /* Footer */
        .footer {
            background: var(--primary-navy);
            color: white;
            padding: 3rem 2rem 2rem;
        }

        .footer-container {
            max-width: 1280px;
            margin: 0 auto;
            text-align: center;
        }

        .footer-brand {
            font-size: 2rem;
            font-weight: 700;
            color: var(--gold-accent);
            margin-bottom: 1rem;
        }

        .footer-text {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 2rem;
        }

        .footer-bottom {
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.5);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }

            .hero-subtitle {
                font-size: 1.125rem;
            }

            .search-form {
                grid-template-columns: 1fr;
            }

            .navbar-menu {
                display: none;
            }

            .hotels-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <!-- Navigation -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="index.php" class="navbar-brand">
                <span class="navbar-logo">🏨</span>
                <span class="navbar-title">HMS</span>
            </a>
            <div class="navbar-menu">
                <?php if ($isLoggedIn): ?>
                    <?php if ($currentUser['role'] === 'customer'): ?>
                        <a href="bookings.php" class="navbar-link">My Bookings</a>
                        <a href="profile.php" class="navbar-link">Profile</a>
                        <a href="../auth/logout.php" class="navbar-link">Logout</a>
                    <?php else: ?>
                        <a href="../<?php echo $currentUser['role']; ?>/dashboard.php" class="navbar-link">Dashboard</a>
                        <a href="../auth/logout.php" class="navbar-link">Logout</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="../auth/login.php" class="navbar-link">Sign In</a>
                    <a href="../auth/register.php" class="btn btn-primary" style="color: white; padding: 0.5rem 1.5rem;">Get Started</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-container">
            <h1 class="hero-title">
                Discover Your Perfect<br>
                <span class="accent">Luxury Stay</span>
            </h1>
            <p class="hero-subtitle">
                Experience world-class hospitality at premium hotels.<br>
                Book your dream accommodation with confidence.
            </p>

            <!-- Search Box -->
            <div class="search-box">
                <form action="search.php" method="GET" class="search-form">
                    <div class="search-field">
                        <label class="search-label">📍 Destination</label>
                        <select name="city" class="search-input" required>
                            <option value="">Select City</option>
                            <?php foreach ($cities as $city): ?>
                                <option value="<?php echo htmlspecialchars($city); ?>">
                                    <?php echo htmlspecialchars($city); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="search-field">
                        <label class="search-label">📅 Check-in</label>
                        <input type="date" name="check_in" class="search-input" 
                               min="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <div class="search-field">
                        <label class="search-label">📅 Check-out</label>
                        <input type="date" name="check_out" class="search-input" 
                               min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                    </div>

                    <div class="search-field">
                        <label class="search-label">👥 Guests</label>
                        <select name="guests" class="search-input" required>
                            <option value="1">1 Guest</option>
                            <option value="2">2 Guests</option>
                            <option value="3">3 Guests</option>
                            <option value="4">4 Guests</option>
                            <option value="5">5+ Guests</option>
                        </select>
                    </div>

                    <button type="submit" class="search-button">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="m21 21-4.35-4.35"></path>
                        </svg>
                        Search Hotels
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="stats-container">
            <div class="stat-item">
                <div class="stat-number"><?php echo $totalHotels; ?>+</div>
                <div class="stat-label">Premium Hotels</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $totalCities; ?>+</div>
                <div class="stat-label">Cities</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $totalBookings; ?>+</div>
                <div class="stat-label">Happy Guests</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">24/7</div>
                <div class="stat-label">Customer Support</div>
            </div>
        </div>
    </section>

    <!-- Featured Hotels Section -->
    <section class="featured">
        <div class="featured-container">
            <div class="section-header">
                <h2 class="section-title">Featured Hotels</h2>
                <p class="section-subtitle">Handpicked luxury accommodations for your perfect stay</p>
            </div>

            <div class="hotels-grid">
                <?php foreach ($featuredHotels as $hotel): ?>
                    <div class="hotel-card" onclick="location.href='hotel-details.php?id=<?php echo $hotel['hotel_id']; ?>'">
                        <div class="hotel-image">
                            🏨
                        </div>
                        <div class="hotel-content">
                            <div class="hotel-header">
                                <div>
                                    <h3 class="hotel-name"><?php echo htmlspecialchars($hotel['hotel_name']); ?></h3>
                                    <p class="hotel-location">
                                        📍 <?php echo htmlspecialchars($hotel['city']); ?>, <?php echo htmlspecialchars($hotel['country']); ?>
                                    </p>
                                </div>
                                <div class="hotel-rating">
                                    <?php echo str_repeat('⭐', $hotel['star_rating']); ?>
                                </div>
                            </div>
                            <div class="hotel-price">
                                <span class="price-label">Starting from</span>
                                <span class="price-amount"><?php echo formatCurrency($hotel['starting_price'] ?? 0); ?>/night</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-brand">HMS</div>
            <p class="footer-text">Your gateway to luxury accommodations worldwide</p>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> HMS. All rights reserved. | Premium Hotel Booking Service</p>
            </div>
        </div>
    </footer>

</body>
</html>

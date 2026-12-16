<?php
/**
 * LUXESTAY Customer Search Results Page
 * Display hotels matching search criteria with filters
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';

// Check if user is logged in (optional for search)
$isLoggedIn = isLoggedIn();
$currentUser = $isLoggedIn ? getCurrentUser() : null;

$db = new Database();
$conn = $db->getConnection();

// Get search parameters
$city = $_GET['city'] ?? '';
$checkIn = $_GET['check_in'] ?? '';
$checkOut = $_GET['check_out'] ?? '';
$guests = $_GET['guests'] ?? 1;
$starRating = $_GET['star_rating'] ?? '';
$minPrice = $_GET['min_price'] ?? '';
$maxPrice = $_GET['max_price'] ?? '';
$sortBy = $_GET['sort_by'] ?? 'recommended';

// Validate dates
$checkInDate = $checkIn ? new DateTime($checkIn) : null;
$checkOutDate = $checkOut ? new DateTime($checkOut) : null;
$nights = ($checkInDate && $checkOutDate) ? $checkInDate->diff($checkOutDate)->days : 1;

// Build search query
$query = "SELECT h.*, 
          COUNT(DISTINCT r.room_id) as total_rooms,
          MIN(r.price_per_night) as starting_price,
          COUNT(DISTINCT ha.amenity_id) as amenities_count
          FROM hotels h
          LEFT JOIN rooms r ON h.hotel_id = r.hotel_id AND r.status = 'available'
          LEFT JOIN hotel_amenities ha ON h.hotel_id = ha.hotel_id
          WHERE h.status = 'active'";

$params = [];

if ($city) {
    $query .= " AND h.city = ?";
    $params[] = $city;
}

if ($starRating) {
    $query .= " AND h.star_rating = ?";
    $params[] = $starRating;
}

$query .= " GROUP BY h.hotel_id";

// Apply price filter after grouping
if ($minPrice) {
    $query .= " HAVING starting_price >= ?";
    $params[] = $minPrice;
}

if ($maxPrice) {
    if ($minPrice) {
        $query .= " AND starting_price <= ?";
    } else {
        $query .= " HAVING starting_price <= ?";
    }
    $params[] = $maxPrice;
}

// Apply sorting
switch ($sortBy) {
    case 'price_low':
        $query .= " ORDER BY starting_price ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY starting_price DESC";
        break;
    case 'rating':
        $query .= " ORDER BY h.star_rating DESC, starting_price ASC";
        break;
    case 'name':
        $query .= " ORDER BY h.hotel_name ASC";
        break;
    default:
        $query .= " ORDER BY h.star_rating DESC, starting_price ASC";
}

$stmt = $conn->prepare($query);
$stmt->execute($params);
$hotels = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all cities for filter
$stmt = $conn->query("SELECT DISTINCT city FROM hotels WHERE status = 'active' ORDER BY city");
$cities = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Get price range for filter
$stmt = $conn->query("SELECT MIN(r.price_per_night) as min_price, MAX(r.price_per_night) as max_price 
                      FROM rooms r JOIN hotels h ON r.hotel_id = h.hotel_id 
                      WHERE h.status = 'active' AND r.status = 'available'");
$priceRange = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - HMS</title>
    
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
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg-primary);
        }

        /* Navigation */
        .navbar {
            position: sticky;
            top: 0;
            background: white;
            border-bottom: 1px solid var(--border-color);
            z-index: 100;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .navbar-container {
            max-width: 1400px;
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
            color: var(--primary-navy);
            letter-spacing: 0.5px;
        }

        .navbar-title .accent {
            color: var(--gold-accent);
        }

        .navbar-menu {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .navbar-link {
            color: var(--text-primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .navbar-link:hover {
            color: var(--gold-accent);
        }

        /* Main Container */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 2rem;
            align-items: start;
        }

        /* Search Header */
        .search-header {
            background: linear-gradient(135deg, var(--primary-navy) 0%, #1a3a5a 100%);
            color: white;
            padding: 3rem 2rem;
            margin-bottom: 2rem;
        }

        .search-header-content {
            max-width: 1400px;
            margin: 0 auto;
        }

        .search-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .search-subtitle {
            font-size: 1.125rem;
            opacity: 0.9;
        }

        .search-params {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }

        .search-param {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
        }

        .search-param svg {
            opacity: 0.8;
        }

        /* Filters Sidebar */
        .filters-sidebar {
            position: sticky;
            top: 100px;
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        }

        .filters-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-color);
        }

        .filters-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .filters-clear {
            color: var(--gold-accent);
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }

        .filter-group {
            margin-bottom: 1.5rem;
        }

        .filter-label {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.75rem;
            display: block;
        }

        .filter-select,
        .filter-input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .filter-select:focus,
        .filter-input:focus {
            outline: none;
            border-color: var(--gold-accent);
            box-shadow: 0 0 0 3px rgba(201, 164, 92, 0.1);
        }

        .filter-price-range {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
        }

        .filter-stars {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .filter-star-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .filter-star-option:hover {
            background: var(--bg-secondary);
        }

        .filter-star-option input[type="radio"] {
            cursor: pointer;
        }

        .filter-apply {
            width: 100%;
            padding: 0.875rem;
            background: linear-gradient(135deg, var(--primary-navy) 0%, #1a3a5a 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
            margin-top: 1rem;
        }

        .filter-apply:hover {
            transform: translateY(-2px);
        }

        /* Results Section */
        .results-section {
            min-height: 500px;
        }

        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .results-count {
            font-weight: 600;
            color: var(--text-primary);
        }

        .results-count .number {
            color: var(--gold-accent);
        }

        .results-sort {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .sort-label {
            font-weight: 500;
            color: var(--text-secondary);
        }

        .sort-select {
            padding: 0.5rem 1rem;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 0.95rem;
            cursor: pointer;
        }

        /* Hotel Cards */
        .hotels-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .hotel-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
            display: grid;
            grid-template-columns: 280px 1fr;
            cursor: pointer;
        }

        .hotel-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .hotel-image {
            width: 100%;
            height: 100%;
            min-height: 220px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
        }

        .hotel-info {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .hotel-header {
            margin-bottom: 1rem;
        }

        .hotel-top {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 0.5rem;
        }

        .hotel-name {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .hotel-rating {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            color: var(--gold-accent);
            font-size: 1.125rem;
        }

        .hotel-location {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-secondary);
            font-size: 0.95rem;
            margin-bottom: 0.75rem;
        }

        .hotel-amenities {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .amenity-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.75rem;
            background: var(--bg-secondary);
            border-radius: 6px;
            font-size: 0.875rem;
            color: var(--text-secondary);
        }

        .hotel-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
        }

        .hotel-price {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .price-label {
            font-size: 0.875rem;
            color: var(--text-secondary);
        }

        .price-amount {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--primary-navy);
        }

        .price-night {
            font-size: 0.95rem;
            font-weight: 400;
            color: var(--text-secondary);
        }

        .hotel-cta {
            padding: 0.75rem 2rem;
            background: linear-gradient(135deg, var(--gold-accent) 0%, #b8935a 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .hotel-cta:hover {
            transform: translateY(-2px);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 12px;
        }

        .empty-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }

        .empty-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .empty-text {
            color: var(--text-secondary);
            margin-bottom: 1.5rem;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .main-container {
                grid-template-columns: 1fr;
            }

            .filters-sidebar {
                position: static;
            }

            .hotel-card {
                grid-template-columns: 1fr;
            }

            .hotel-image {
                min-height: 200px;
            }
        }

        @media (max-width: 768px) {
            .search-header {
                padding: 2rem 1rem;
            }

            .search-params {
                flex-direction: column;
                gap: 0.75rem;
            }

            .results-header {
                flex-direction: column;
                align-items: start;
                gap: 1rem;
            }

            .navbar-menu {
                display: none;
            }
        }
    </style>
    <script src="../assets/js/theme-toggle.js" defer></script>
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
                    <a href="../auth/register.php" class="btn btn-primary" style="padding: 0.5rem 1.5rem;">Get Started</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Search Header -->
    <div class="search-header">
        <div class="search-header-content">
            <h1 class="search-title">
                <?php echo $city ? htmlspecialchars($city) : 'All'; ?> Hotels
            </h1>
            <p class="search-subtitle">
                <?php echo count($hotels); ?> properties found
            </p>
            <?php if ($checkIn && $checkOut): ?>
                <div class="search-params">
                    <div class="search-param">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span><?php echo date('M d, Y', strtotime($checkIn)); ?> - <?php echo date('M d, Y', strtotime($checkOut)); ?></span>
                    </div>
                    <div class="search-param">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <span><?php echo $guests; ?> Guest<?php echo $guests > 1 ? 's' : ''; ?></span>
                    </div>
                    <div class="search-param">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        <span><?php echo $nights; ?> Night<?php echo $nights > 1 ? 's' : ''; ?></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Container -->
    <div class="main-container">
        
        <!-- Filters Sidebar -->
        <aside class="filters-sidebar">
            <div class="filters-header">
                <h2 class="filters-title">Filters</h2>
                <a href="search.php?city=<?php echo urlencode($city); ?>&check_in=<?php echo urlencode($checkIn); ?>&check_out=<?php echo urlencode($checkOut); ?>&guests=<?php echo urlencode($guests); ?>" class="filters-clear">Clear All</a>
            </div>

            <form method="GET" action="search.php">
                <!-- Hidden fields to preserve search params -->
                <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($checkIn); ?>">
                <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($checkOut); ?>">
                <input type="hidden" name="guests" value="<?php echo htmlspecialchars($guests); ?>">

                <!-- City Filter -->
                <div class="filter-group">
                    <label class="filter-label">📍 Destination</label>
                    <select name="city" class="filter-select">
                        <option value="">All Cities</option>
                        <?php foreach ($cities as $cityOption): ?>
                            <option value="<?php echo htmlspecialchars($cityOption); ?>" 
                                    <?php echo $city === $cityOption ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cityOption); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Star Rating Filter -->
                <div class="filter-group">
                    <label class="filter-label">⭐ Star Rating</label>
                    <div class="filter-stars">
                        <label class="filter-star-option">
                            <input type="radio" name="star_rating" value="" <?php echo !$starRating ? 'checked' : ''; ?>>
                            <span>All Ratings</span>
                        </label>
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <label class="filter-star-option">
                                <input type="radio" name="star_rating" value="<?php echo $i; ?>" 
                                       <?php echo $starRating == $i ? 'checked' : ''; ?>>
                                <span><?php echo str_repeat('⭐', $i); ?> (<?php echo $i; ?> Star<?php echo $i > 1 ? 's' : ''; ?>)</span>
                            </label>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Price Range Filter -->
                <div class="filter-group">
                    <label class="filter-label">💰 Price Range (per night)</label>
                    <div class="filter-price-range">
                        <input type="number" name="min_price" class="filter-input" 
                               placeholder="Min" min="0" value="<?php echo htmlspecialchars($minPrice); ?>">
                        <input type="number" name="max_price" class="filter-input" 
                               placeholder="Max" min="0" value="<?php echo htmlspecialchars($maxPrice); ?>">
                    </div>
                    <small style="color: var(--text-secondary); font-size: 0.75rem; margin-top: 0.5rem; display: block;">
                        Range: <?php echo formatCurrency($priceRange['min_price'] ?? 0); ?> - <?php echo formatCurrency($priceRange['max_price'] ?? 0); ?>
                    </small>
                </div>

                <button type="submit" class="filter-apply">Apply Filters</button>
            </form>
        </aside>

        <!-- Results Section -->
        <main class="results-section">
            
            <!-- Results Header -->
            <div class="results-header">
                <div class="results-count">
                    <span class="number"><?php echo count($hotels); ?></span> propert<?php echo count($hotels) === 1 ? 'y' : 'ies'; ?> found
                </div>
                <div class="results-sort">
                    <span class="sort-label">Sort by:</span>
                    <select class="sort-select" onchange="window.location.href='search.php?city=<?php echo urlencode($city); ?>&check_in=<?php echo urlencode($checkIn); ?>&check_out=<?php echo urlencode($checkOut); ?>&guests=<?php echo urlencode($guests); ?>&star_rating=<?php echo urlencode($starRating); ?>&min_price=<?php echo urlencode($minPrice); ?>&max_price=<?php echo urlencode($maxPrice); ?>&sort_by=' + this.value">
                        <option value="recommended" <?php echo $sortBy === 'recommended' ? 'selected' : ''; ?>>Recommended</option>
                        <option value="price_low" <?php echo $sortBy === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo $sortBy === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="rating" <?php echo $sortBy === 'rating' ? 'selected' : ''; ?>>Star Rating</option>
                        <option value="name" <?php echo $sortBy === 'name' ? 'selected' : ''; ?>>Name (A-Z)</option>
                    </select>
                </div>
            </div>

            <!-- Hotels List -->
            <?php if (count($hotels) > 0): ?>
                <div class="hotels-list">
                    <?php foreach ($hotels as $hotel): ?>
                        <div class="hotel-card" onclick="window.location.href='hotel-details.php?id=<?php echo $hotel['hotel_id']; ?>&check_in=<?php echo urlencode($checkIn); ?>&check_out=<?php echo urlencode($checkOut); ?>&guests=<?php echo urlencode($guests); ?>'">
                            <div class="hotel-image">
                                🏨
                            </div>
                            <div class="hotel-info">
                                <div class="hotel-header">
                                    <div class="hotel-top">
                                        <div>
                                            <h3 class="hotel-name"><?php echo htmlspecialchars($hotel['hotel_name']); ?></h3>
                                            <div class="hotel-location">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                                    <circle cx="12" cy="10" r="3"></circle>
                                                </svg>
                                                <span><?php echo htmlspecialchars($hotel['city']); ?>, <?php echo htmlspecialchars($hotel['country']); ?></span>
                                            </div>
                                        </div>
                                        <div class="hotel-rating">
                                            <?php echo str_repeat('⭐', $hotel['star_rating']); ?>
                                        </div>
                                    </div>
                                    
                                    <?php if ($hotel['amenities_count'] > 0): ?>
                                        <div class="hotel-amenities">
                                            <span class="amenity-badge">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M12 2v20M2 12h20"></path>
                                                </svg>
                                                <?php echo $hotel['amenities_count']; ?> Amenities
                                            </span>
                                            <span class="amenity-badge">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                                </svg>
                                                <?php echo $hotel['total_rooms']; ?> Rooms
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="hotel-footer">
                                    <div class="hotel-price">
                                        <span class="price-label">Starting from</span>
                                        <div>
                                            <span class="price-amount"><?php echo formatCurrency($hotel['starting_price'] ?? 0); ?></span>
                                            <span class="price-night">/night</span>
                                        </div>
                                        <?php if ($nights > 1): ?>
                                            <span class="price-label">Total: <?php echo formatCurrency(($hotel['starting_price'] ?? 0) * $nights); ?> for <?php echo $nights; ?> nights</span>
                                        <?php endif; ?>
                                    </div>
                                    <button class="hotel-cta" onclick="event.stopPropagation(); window.location.href='hotel-details.php?id=<?php echo $hotel['hotel_id']; ?>&check_in=<?php echo urlencode($checkIn); ?>&check_out=<?php echo urlencode($checkOut); ?>&guests=<?php echo urlencode($guests); ?>'">
                                        View Details
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">🔍</div>
                    <h2 class="empty-title">No Hotels Found</h2>
                    <p class="empty-text">We couldn't find any hotels matching your search criteria.<br>Try adjusting your filters or search parameters.</p>
                    <a href="index.php" class="btn btn-primary">Back to Home</a>
                </div>
            <?php endif; ?>

        </main>

    </div>

</body>
</html>

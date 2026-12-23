<?php
/**
 * LUXESTAY Customer Landing Page
 * Hotel discovery and booking search experience.
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';

// Check if user is logged in (optional for landing page)
$isLoggedIn = isLoggedIn();
$currentUser = $isLoggedIn ? getCurrentUser() : null;

// Keep dashboard navigation restricted to known application roles.
$dashboardUrl = null;
if ($isLoggedIn && is_array($currentUser)) {
    $dashboardUrls = [
        'admin' => '../admin/dashboard.php',
        'manager' => '../manager/dashboard.php',
    ];
    $dashboardUrl = $dashboardUrls[$currentUser['role'] ?? ''] ?? null;
}

$db = new Database();
$conn = $db->getConnection();

// Get active destinations for the search form.
$stmt = $conn->query("SELECT DISTINCT city FROM hotels WHERE status = 'active' AND city IS NOT NULL AND city <> '' ORDER BY city");
$cities = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Featured active hotels, ordered by rating, with actual room counts and rates.
$stmt = $conn->query("SELECT h.*, COUNT(DISTINCT r.room_id) as total_rooms, MIN(r.price_per_night) as starting_price
                      FROM hotels h
                      LEFT JOIN rooms r ON h.hotel_id = r.hotel_id
                      WHERE h.status = 'active'
                      GROUP BY h.hotel_id
                      ORDER BY h.star_rating DESC, h.hotel_name ASC
                      LIMIT 6");
$featuredHotels = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Live counts for the overview strip. Completed bookings are labelled as stays,
// not as customer satisfaction or unique guests.
$stmt = $conn->query("SELECT COUNT(*) as count FROM hotels WHERE status = 'active'");
$totalHotels = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $conn->query("SELECT COUNT(DISTINCT city) as count FROM hotels WHERE status = 'active' AND city IS NOT NULL AND city <> ''");
$totalCities = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE booking_status = 'completed'");
$totalCompletedStays = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'available'");
$totalAvailableRooms = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#080F1B">
    <meta name="description" content="Discover hotels and available rooms with HMS. Search destinations, compare stays and reserve your next trip.">
    <title>HMS — Discover your next stay</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://images.unsplash.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/design-system/reset.css">
    <link rel="stylesheet" href="../assets/css/customer-home.css">
    <script src="../assets/js/customer-home.js" defer></script>
    <script src="../assets/js/theme-toggle.js" defer></script>
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header" id="top">
        <nav class="navbar page-width" aria-label="Main navigation">
            <a href="index.php" class="brand" aria-label="HMS home">
                <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M5 25V12.5L16 5l11 7.5V25H5Z"/><path d="M11 25v-7h10v7M11 13h.01M16 13h.01M21 13h.01"/></svg></span>
                <span class="brand-copy"><strong>HMS</strong><small>HOTEL MANAGEMENT</small></span>
            </a>

            <button class="nav-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="customer-navigation">
                <span></span><span></span><span></span>
            </button>

            <div class="nav-menu" id="customer-navigation">
                <div class="nav-links">
                    <a href="#top" class="nav-link is-current" aria-current="page">Home</a>
                    <a href="#search" class="nav-link">Find a stay</a>
                    <a href="#featured" class="nav-link">Featured hotels</a>
                </div>
                <div class="nav-actions">
                    <?php if ($isLoggedIn && is_array($currentUser)): ?>
                        <?php if (($currentUser['role'] ?? '') === 'customer'): ?>
                            <a href="bookings.php" class="nav-link">My bookings</a>
                            <div class="nav-account">
                                <a href="profile.php" class="nav-avatar" aria-label="Open profile">
                                    <span aria-hidden="true"><?php echo htmlspecialchars(strtoupper(substr($currentUser['full_name'] ?? $currentUser['username'] ?? 'U', 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
                                </a>
                                <a href="../auth/logout.php" class="nav-logout" aria-label="Log out"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg><span>Log out</span></a>
                            </div>
                        <?php elseif ($dashboardUrl !== null): ?>
                            <a href="<?php echo htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8'); ?>" class="nav-link">Dashboard</a>
                            <a href="../auth/logout.php" class="nav-login">Log out</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="../auth/login.php" class="nav-login">Sign in</a>
                        <a href="../auth/register.php" class="button button-primary nav-register">Create account <span aria-hidden="true">↗</span></a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <main id="main-content">
        <section class="hero" aria-labelledby="hero-title">
            <div class="hero-image" aria-hidden="true"></div>
            <div class="hero-overlay" aria-hidden="true"></div>
            <div class="hero-orb hero-orb-one" aria-hidden="true"></div>
            <div class="hero-orb hero-orb-two" aria-hidden="true"></div>
            <div class="page-width hero-inner">
                <div class="hero-copy" data-reveal>
                    <span class="hero-kicker"><i></i> THOUGHTFUL STAYS, BEAUTIFULLY FOUND</span>
                    <h1 id="hero-title">Discover your perfect<br><span>luxury stay.</span></h1>
                    <p>Experience world-class hospitality at premium hotels. Book your dream accommodation with confidence.</p>
                    <div class="hero-proof"><span class="proof-stars" aria-label="A warm welcome">★★★★★</span><span>Find a stay that feels like yours</span></div>
                </div>

                <form action="search.php" method="GET" class="search-panel" id="search" data-reveal data-reveal-delay="100">
                    <div class="search-panel-heading"><div><span class="search-kicker">PLAN YOUR GETAWAY</span><h2>Find your next stay</h2></div><span class="search-step">01 <i></i> 04</span></div>
                    <div class="search-fields">
                        <div class="search-field destination-field">
                            <label for="destination"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 7-8 12-8 12S4 17 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>Destination</label>
                            <select name="city" id="destination" required>
                                <option value="">Select a city</option>
                                <?php foreach ($cities as $city): ?>
                                    <option value="<?php echo htmlspecialchars($city, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($city, ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="search-field">
                            <label for="check-in"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>Check-in</label>
                            <input type="date" name="check_in" id="check-in" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="search-field">
                            <label for="check-out"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>Check-out</label>
                            <input type="date" name="check_out" id="check-out" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                        </div>
                        <div class="search-field guests-field">
                            <label for="guests"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M22 11h-6"/></svg>Guests</label>
                            <select name="guests" id="guests" required>
                                <option value="1">1 guest</option>
                                <option value="2">2 guests</option>
                                <option value="3">3 guests</option>
                                <option value="4">4 guests</option>
                                <option value="5">5+ guests</option>
                            </select>
                        </div>
                        <button type="submit" class="search-button"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg><span>Search hotels</span><b aria-hidden="true">→</b></button>
                    </div>
                    <p class="search-caption"><span class="secure-icon" aria-hidden="true">✓</span> Search real properties and room availability in the HMS collection.</p>
                </form>
            </div>
            <div class="hero-bottom page-width"><span>DESTINATIONS TO DISCOVER</span><div class="destination-chips">
                <?php foreach (array_slice($cities, 0, 4) as $city): ?>
                    <a href="#search" data-city="<?php echo htmlspecialchars($city, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($city, ENT_QUOTES, 'UTF-8'); ?></a>
                <?php endforeach; ?>
            </div><span class="hero-scroll-cue"><i></i> SCROLL TO EXPLORE</span></div>
        </section>

        <section class="stats-section" aria-label="Current HMS collection statistics">
            <div class="page-width stats-grid">
                <article class="stat-item"><span class="stat-icon stat-blue"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7"/></svg></span><div><strong><?php echo number_format($totalHotels); ?></strong><span>Active hotels</span></div></article>
                <article class="stat-item"><span class="stat-icon stat-gold"><svg viewBox="0 0 24 24"><path d="M20 10c0 7-8 12-8 12S4 17 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span><div><strong><?php echo number_format($totalCities); ?></strong><span>Destinations</span></div></article>
                <article class="stat-item"><span class="stat-icon stat-green"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h7"/></svg></span><div><strong><?php echo number_format($totalCompletedStays); ?></strong><span>Completed stays</span></div></article>
                <article class="stat-item"><span class="stat-icon stat-violet"><svg viewBox="0 0 24 24"><path d="M3 20V9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v11M2 20h20M6 7V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2"/></svg></span><div><strong><?php echo number_format($totalAvailableRooms); ?></strong><span>Rooms available</span></div></article>
            </div>
        </section>

        <section class="featured-section" id="featured" aria-labelledby="featured-heading">
            <div class="page-width">
                <div class="section-heading" data-reveal><div><span class="section-kicker">A PLACE TO CALL YOUR OWN</span><h2 id="featured-heading">Featured <span>stays.</span></h2><p>Explore a handpicked selection from the HMS collection.</p></div><span class="featured-count"><?php echo number_format(count($featuredHotels)); ?> FEATURED PROPERTIES</span></div>

                <?php if (count($featuredHotels) > 0): ?>
                    <div class="hotels-grid">
                        <?php foreach ($featuredHotels as $hotelIndex => $hotel): ?>
                            <?php
                            $hotelId = (int) $hotel['hotel_id'];
                            $hotelRating = max(0, min(5, (int) ($hotel['star_rating'] ?? 0)));
                            $startingPrice = $hotel['starting_price'] !== null ? (float) $hotel['starting_price'] : null;
                            $roomCount = (int) ($hotel['total_rooms'] ?? 0);
                            ?>
                            <article class="hotel-card" data-reveal data-reveal-delay="<?php echo ($hotelIndex % 3) * 80; ?>">
                                <a class="hotel-card-link" href="hotel-details.php?id=<?php echo $hotelId; ?>" aria-label="Explore <?php echo htmlspecialchars($hotel['hotel_name'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <div class="hotel-visual hotel-visual-<?php echo $hotelIndex % 6; ?>" role="img" aria-label="Illustrative luxury hotel photography">
                                        <span class="hotel-image-label"><i></i> HMS COLLECTION</span>
                                        <span class="hotel-image-count"><?php echo number_format($roomCount); ?> ROOMS</span>
                                        <span class="hotel-image-arrow" aria-hidden="true">↗</span>
                                    </div>
                                    <div class="hotel-content">
                                        <div class="hotel-rating" aria-label="<?php echo $hotelRating; ?> out of 5 stars"><span><?php echo $hotelRating > 0 ? str_repeat('★', $hotelRating) : 'Not rated'; ?></span><small><?php echo $hotelRating > 0 ? number_format($hotelRating, 1) . ' / 5' : 'New listing'; ?></small></div>
                                        <h3 class="hotel-name"><?php echo htmlspecialchars($hotel['hotel_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                        <p class="hotel-location"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 7-8 12-8 12S4 17 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><?php echo htmlspecialchars($hotel['city'] ?? 'Location available on request', ENT_QUOTES, 'UTF-8'); ?><?php if (!empty($hotel['country'])): ?>, <?php echo htmlspecialchars($hotel['country'], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></p>
                                        <div class="hotel-card-footer"><div class="hotel-price"><span>Starting from</span><?php if ($startingPrice !== null): ?><strong><?php echo htmlspecialchars(formatCurrency($startingPrice), ENT_QUOTES, 'UTF-8'); ?><small> / night</small></strong><?php else: ?><strong class="price-unavailable">Rates on request</strong><?php endif; ?></div><span class="hotel-cta" aria-hidden="true">Explore <b>→</b></span></div>
                                    </div>
                                </a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-hotels"><span class="empty-hotels-icon"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7"/></svg></span><h3>New stays are on their way</h3><p>There are no active hotels to feature just yet. Please check back soon.</p></div>
                <?php endif; ?>
            </div>
        </section>

    </main>

    <footer class="site-footer">
        <div class="page-width footer-main">
            <div class="footer-brand-column"><a href="index.php" class="brand"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M5 25V12.5L16 5l11 7.5V25H5Z"/><path d="M11 25v-7h10v7M11 13h.01M16 13h.01M21 13h.01"/></svg></span><span class="brand-copy"><strong>HMS</strong><small>HOTEL MANAGEMENT</small></span></a><p>Your gateway to remarkable stays and thoughtful hospitality.</p></div>
            <div class="footer-links"><a href="#search">Find a stay</a><a href="#featured">Featured hotels</a><?php if ($isLoggedIn && ($currentUser['role'] ?? '') === 'customer'): ?><a href="bookings.php">My bookings</a><?php else: ?><a href="../auth/login.php">Sign in</a><?php endif; ?></div>
        </div>
        <div class="page-width footer-bottom"><span>© <?php echo date('Y'); ?> HMS. All rights reserved.</span><a href="#top">Back to top ↑</a></div>
    </footer>
</body>
</html>

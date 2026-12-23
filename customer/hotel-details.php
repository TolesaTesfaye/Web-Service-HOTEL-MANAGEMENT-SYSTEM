<?php
/**
 * LUXESTAY Customer Hotel Details Page
 * Hotel information, amenities, room inventory and reservation entry point.
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';

// Hotel details are public; customer-only actions remain protected by booking.php.
$isLoggedIn = isLoggedIn();
$currentUser = $isLoggedIn ? getCurrentUser() : null;
$isCustomer = $isLoggedIn && (($currentUser['role'] ?? '') === 'customer');

$dashboardUrls = [
    'admin' => '../admin/dashboard.php',
    'manager' => '../manager/dashboard.php',
];
$dashboardUrl = $isLoggedIn ? ($dashboardUrls[$currentUser['role'] ?? ''] ?? null) : null;

$db = new Database();
$conn = $db->getConnection();

// Validate incoming search values before using them in links or date calculations.
$hotelId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$checkInInput = trim((string) ($_GET['check_in'] ?? ''));
$checkOutInput = trim((string) ($_GET['check_out'] ?? ''));
$checkInDate = $checkInInput ? DateTimeImmutable::createFromFormat('!Y-m-d', $checkInInput) : false;
$checkOutDate = $checkOutInput ? DateTimeImmutable::createFromFormat('!Y-m-d', $checkOutInput) : false;
$checkIn = ($checkInDate && $checkInDate->format('Y-m-d') === $checkInInput) ? $checkInInput : '';
$checkOut = ($checkOutDate && $checkOutDate->format('Y-m-d') === $checkOutInput) ? $checkOutInput : '';
if (!$checkIn || !$checkOut || $checkOut <= $checkIn) {
    $checkIn = '';
    $checkOut = '';
    $checkInDate = false;
    $checkOutDate = false;
}
$guestCount = filter_var($_GET['guests'] ?? 1, FILTER_VALIDATE_INT);
$guestCount = ($guestCount && $guestCount > 0) ? min($guestCount, 20) : 1;
$nights = ($checkInDate && $checkOutDate) ? $checkInDate->diff($checkOutDate)->days : 0;

// Get active hotel details
$stmt = $conn->prepare("SELECT * FROM hotels WHERE hotel_id = ? AND status = 'active' LIMIT 1");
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

// Get rooms currently marked available, grouped below by room type.
$stmt = $conn->prepare("SELECT r.*, rt.type_name, rt.description as type_description, rt.max_occupancy
                        FROM rooms r
                        JOIN room_types rt ON r.room_type_id = rt.room_type_id
                        WHERE r.hotel_id = ? AND r.status = 'available'
                        ORDER BY r.price_per_night ASC");
$stmt->execute([$hotelId]);
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

$roomsByType = [];
foreach ($rooms as $room) {
    $typeId = $room['room_type_id'];
    if (!isset($roomsByType[$typeId])) {
        $roomsByType[$typeId] = [
            'info' => $room,
            'available_count' => 0,
            'rooms' => [],
        ];
    }
    $roomsByType[$typeId]['available_count']++;
    $roomsByType[$typeId]['rooms'][] = $room;
}

// Nearby stays in the same city, with real room counts.
$stmt = $conn->prepare("SELECT h.hotel_id, h.hotel_name, h.city, h.country, h.star_rating,
                        COUNT(DISTINCT r.room_id) as total_rooms
                        FROM hotels h
                        LEFT JOIN rooms r ON h.hotel_id = r.hotel_id
                        WHERE h.status = 'active' AND h.city = ?
                        GROUP BY h.hotel_id
                        ORDER BY h.star_rating DESC, h.hotel_name ASC
                        LIMIT 5");
$stmt->execute([$hotel['city']]);
$nearbyHotels = $stmt->fetchAll(PDO::FETCH_ASSOC);

$hotelRating = max(0, min(5, (int) ($hotel['star_rating'] ?? 0)));
$availableRoomPrices = array_column($rooms, 'price_per_night');
$startingPrice = $availableRoomPrices ? (float) min($availableRoomPrices) : null;
$mapAddress = implode(', ', array_filter([$hotel['address'] ?? '', $hotel['city'] ?? '', $hotel['country'] ?? '']));
$mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($mapAddress);
$hotelContactPhone = !empty($hotel['phone']) ? preg_replace('/[^0-9+]/', '', $hotel['phone']) : '';
$hotelContactEmail = $hotel['email'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#080F1B">
    <meta name="description" content="Explore <?php echo htmlspecialchars($hotel['hotel_name'], ENT_QUOTES, 'UTF-8'); ?> in <?php echo htmlspecialchars($hotel['city'] ?? '', ENT_QUOTES, 'UTF-8'); ?>. Review facilities, room details and current rates with LUXESTAY.">
    <title><?php echo htmlspecialchars($hotel['hotel_name'], ENT_QUOTES, 'UTF-8'); ?> — HMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://images.unsplash.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/design-system/reset.css">
    <link rel="stylesheet" href="../assets/css/customer-account.css">
    <link rel="stylesheet" href="../assets/css/customer-hotel-details.css">
    <script src="../assets/js/customer-hotel-details.js" defer></script>
    <script src="../assets/js/theme-toggle.js" defer></script>
</head>
<body>
    <a class="skip-link" href="#hotel-content">Skip to hotel details</a>
    <header class="hotel-header">
        <nav class="hotel-nav page-width" aria-label="Main navigation">
            <a class="brand" href="index.php" aria-label="HMS home">
                <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M5 25V12.5L16 5l11 7.5V25H5Z"/><path d="M11 25v-7h10v7M11 13h.01M16 13h.01M21 13h.01"/></svg></span>
                <span class="brand-copy"><strong>HMS</strong><small>HOTEL MANAGEMENT</small></span>
            </a>
            <button class="hotel-nav-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="hotel-navigation"><span></span><span></span><span></span></button>
            <div class="hotel-nav-menu" id="hotel-navigation">
                <a class="hotel-nav-link" href="index.php">Discover stays</a>
                <a class="hotel-nav-link" href="index.php#featured">Featured hotels</a>
                <?php if ($isCustomer): ?>
                    <a class="hotel-nav-link" href="bookings.php">My bookings</a>
                    <a class="hotel-nav-link" href="profile.php">Profile</a>
                    <a class="hotel-nav-link" href="../api/index.php" target="_blank" rel="noopener">API Documentation</a>
                    <a class="hotel-nav-link" href="../index.php#integration">REST API</a>
                    <a class="hotel-nav-link" href="../testing/api-tester.html" target="_blank" rel="noopener">API Testing</a>
                    <a class="hotel-nav-account" href="../auth/logout.php">Log out <span aria-hidden="true">↗</span></a>
                <?php elseif ($dashboardUrl !== null): ?>
                    <a class="hotel-nav-link" href="<?php echo htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8'); ?>">Dashboard</a>
                    <a class="hotel-nav-account" href="../auth/logout.php">Log out <span aria-hidden="true">↗</span></a>
                <?php else: ?>
                    <a class="hotel-nav-link" href="../auth/login.php">Sign in</a>
                    <a class="hotel-nav-account" href="../auth/register.php">Create account <span aria-hidden="true">↗</span></a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <main id="hotel-content">
        <section class="property-hero" aria-labelledby="hotel-title">
            <div class="property-hero-image" aria-hidden="true"></div>
            <div class="property-hero-shade" aria-hidden="true"></div>
            <div class="page-width property-hero-inner">
                <nav class="property-breadcrumbs" aria-label="Breadcrumb"><a href="index.php">Stays</a><span aria-hidden="true">/</span><a href="search.php?city=<?php echo rawurlencode($hotel['city'] ?? ''); ?>"><?php echo htmlspecialchars($hotel['city'] ?? 'Destination', ENT_QUOTES, 'UTF-8'); ?></a><span aria-hidden="true">/</span><span><?php echo htmlspecialchars($hotel['hotel_name'], ENT_QUOTES, 'UTF-8'); ?></span></nav>
                <div class="property-title-block">
                    <span class="property-eyebrow"><i></i> HMS COLLECTION</span>
                    <h1 id="hotel-title"><?php echo htmlspecialchars($hotel['hotel_name'], ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p class="property-location"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 7-8 12-8 12S4 17 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><?php echo htmlspecialchars(implode(', ', array_filter([$hotel['address'] ?? '', $hotel['city'] ?? '', $hotel['country'] ?? ''])), ENT_QUOTES, 'UTF-8'); ?></p>
                    <div class="property-rating-row"><span class="property-stars" aria-label="<?php echo $hotelRating; ?> out of 5 stars"><?php echo $hotelRating > 0 ? str_repeat('★', $hotelRating) : 'Not rated'; ?></span><?php if ($hotelRating > 0): ?><span class="rating-score"><?php echo number_format($hotelRating, 1); ?> <small>/ 5</small></span><?php endif; ?><span class="property-divider"></span><span class="property-room-count"><?php echo number_format(count($rooms)); ?> rooms currently listed as available</span></div>
                    <div class="property-hero-actions"><a class="property-button property-button-primary" href="#panel-rooms" data-open-tab="panel-rooms">Explore rooms <span aria-hidden="true">↓</span></a><a class="property-button property-button-glass" href="<?php echo htmlspecialchars($mapUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 7-8 12-8 12S4 17 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>View on map <span aria-hidden="true">↗</span></a></div>
                </div>
                <div class="property-price-card"><span>ROOMS FROM</span><?php if ($startingPrice !== null): ?><strong><?php echo htmlspecialchars(formatCurrency($startingPrice), ENT_QUOTES, 'UTF-8'); ?></strong><small>per night · current available rates</small><?php else: ?><strong>Rates on request</strong><small>No available room rates at the moment</small><?php endif; ?></div>
            </div>
            <div class="property-hero-foot page-width"><a href="search.php?city=<?php echo rawurlencode($hotel['city'] ?? ''); ?>"><span aria-hidden="true">←</span> Back to results</a><span class="property-hero-note">ROOM AVAILABILITY IS CONFIRMED DURING BOOKING</span></div>
        </section>

        <div class="page-width hotel-details-layout">
            <div class="hotel-main-column">
                <nav class="hotel-tabs" role="tablist" aria-label="Hotel information">
                    <button class="hotel-tab is-active" id="tab-about" type="button" role="tab" aria-selected="true" aria-controls="panel-about" tabindex="0" data-tab="panel-about">About</button>
                    <button class="hotel-tab" id="tab-facilities" type="button" role="tab" aria-selected="false" aria-controls="panel-facilities" tabindex="-1" data-tab="panel-facilities">Facilities <span><?php echo number_format(count($amenities)); ?></span></button>
                    <button class="hotel-tab" id="tab-rooms" type="button" role="tab" aria-selected="false" aria-controls="panel-rooms" tabindex="-1" data-tab="panel-rooms">Rooms <span><?php echo number_format(count($rooms)); ?></span></button>
                    <button class="hotel-tab" id="tab-location" type="button" role="tab" aria-selected="false" aria-controls="panel-location" tabindex="-1" data-tab="panel-location">Location</button>
                </nav>

                <section class="hotel-tab-panel is-active" id="panel-about" role="tabpanel" aria-labelledby="tab-about" tabindex="0">
                    <div class="section-heading"><div><span class="section-kicker">A CLOSER LOOK</span><h2>About this stay</h2></div></div>
                    <div class="about-layout"><div class="hotel-description"><p><?php echo !empty($hotel['description']) ? nl2br(htmlspecialchars($hotel['description'], ENT_QUOTES, 'UTF-8')) : 'Discover this property and its location in ' . htmlspecialchars($hotel['city'] ?? 'the area', ENT_QUOTES, 'UTF-8') . '.'; ?></p><div class="hotel-about-facts"><div><span class="fact-icon"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13"/></svg></span><span><small>PROPERTY</small><strong><?php echo htmlspecialchars($hotel['hotel_name'], ENT_QUOTES, 'UTF-8'); ?></strong></span></div><div><span class="fact-icon fact-gold"><svg viewBox="0 0 24 24"><path d="M20 10c0 7-8 12-8 12S4 17 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span><span><small>DESTINATION</small><strong><?php echo htmlspecialchars(implode(', ', array_filter([$hotel['city'] ?? '', $hotel['country'] ?? ''])), ENT_QUOTES, 'UTF-8'); ?></strong></span></div></div></div><aside class="about-address-card"><span class="section-kicker">GET IN TOUCH</span><h3>Contact the property</h3><?php if (!empty($hotel['email'])): ?><a href="mailto:<?php echo htmlspecialchars($hotel['email'], ENT_QUOTES, 'UTF-8'); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg><?php echo htmlspecialchars($hotel['email'], ENT_QUOTES, 'UTF-8'); ?></a><?php endif; ?><?php if (!empty($hotelContactPhone)): ?><a href="tel:<?php echo htmlspecialchars($hotelContactPhone, ENT_QUOTES, 'UTF-8'); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3H5a2 2 0 0 0-2 2c0 8.8 7.2 16 16 16a2 2 0 0 0 2-2v-2l-5-2-2 3a14 14 0 0 1-8-8l3-2-2-5Z"/></svg><?php echo htmlspecialchars($hotel['phone'], ENT_QUOTES, 'UTF-8'); ?></a><?php endif; ?><a class="address-map-link" href="<?php echo htmlspecialchars($mapUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">Open directions <span aria-hidden="true">↗</span></a></aside></div>
                </section>

                <section class="hotel-tab-panel" id="panel-facilities" role="tabpanel" aria-labelledby="tab-facilities" tabindex="0" hidden>
                    <div class="section-heading"><div><span class="section-kicker">PROPERTY AMENITIES</span><h2>Facilities &amp; amenities</h2><p>Facilities listed for this hotel.</p></div></div>
                    <?php if (count($amenities) > 0): ?>
                        <div class="amenities-grid">
                            <?php foreach ($amenities as $amenity): ?>
                                <article class="amenity-card"><span class="amenity-icon" aria-hidden="true"><?php echo htmlspecialchars($amenity['icon'] ?? '✦', ENT_QUOTES, 'UTF-8'); ?></span><span><strong><?php echo htmlspecialchars($amenity['amenity_name'], ENT_QUOTES, 'UTF-8'); ?></strong><?php if (!empty($amenity['description'])): ?><small><?php echo htmlspecialchars($amenity['description'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?></span></article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="hotel-empty-state"><span>✦</span><strong>Facilities information isn’t listed yet</strong><p>Contact the hotel directly if you need to confirm a specific amenity.</p></div>
                    <?php endif; ?>
                </section>

                <section class="hotel-tab-panel" id="panel-rooms" role="tabpanel" aria-labelledby="tab-rooms" tabindex="0" hidden>
                    <div class="section-heading rooms-heading"><div><span class="section-kicker">ROOM INVENTORY</span><h2>Choose your room</h2><p>These rooms are currently marked available. Availability is checked again when you continue.</p></div><?php if ($nights > 0): ?><span class="selected-stay-pill"><?php echo number_format($nights); ?> night<?php echo $nights === 1 ? '' : 's'; ?> · <?php echo number_format($guestCount); ?> guest<?php echo $guestCount === 1 ? '' : 's'; ?></span><?php endif; ?></div>
                    <?php if (count($roomsByType) > 0): ?>
                        <div class="room-type-list">
                            <?php foreach ($roomsByType as $typeId => $roomGroup): ?>
                                <?php $roomInfo = $roomGroup['info']; ?>
                                <article class="room-type-card">
                                    <div class="room-type-heading"><div><span class="room-type-kicker">ROOM TYPE</span><h3><?php echo htmlspecialchars($roomInfo['type_name'], ENT_QUOTES, 'UTF-8'); ?></h3><?php if (!empty($roomInfo['type_description'])): ?><p><?php echo htmlspecialchars($roomInfo['type_description'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?></div><span class="room-availability-count"><i></i><?php echo number_format($roomGroup['available_count']); ?> available</span></div>
                                    <div class="room-features"><span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/></svg>Up to <?php echo number_format((int) $roomInfo['max_occupancy']); ?> guests</span><span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 20v-8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v8M2 20h20"/></svg><?php echo htmlspecialchars($roomInfo['type_name'], ENT_QUOTES, 'UTF-8'); ?></span></div>
                                    <div class="room-options">
                                        <?php foreach ($roomGroup['rooms'] as $room): ?>
                                            <?php
                                            $roomId = (int) $room['room_id'];
                                            $bookingParameters = [
                                                'hotel_id' => $hotelId,
                                                'room_id' => $roomId,
                                                'check_in' => $checkIn,
                                                'check_out' => $checkOut,
                                                'guests' => $guestCount,
                                            ];
                                            $bookingUrl = 'booking.php?' . http_build_query($bookingParameters);
                                            ?>
                                            <div class="room-option"><span class="room-thumb" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 20v-8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v8M2 20h20M5 10V7a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3M12 10V7a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3"/></svg></span><span class="room-number">ROOM <?php echo htmlspecialchars((string) $room['room_number'], ENT_QUOTES, 'UTF-8'); ?></span><span class="room-rate"><strong><?php echo htmlspecialchars(formatCurrency((float) $room['price_per_night']), ENT_QUOTES, 'UTF-8'); ?></strong><small>/ night</small></span><?php if ($isCustomer && $checkIn && $checkOut): ?><a class="room-book-link" href="<?php echo htmlspecialchars($bookingUrl, ENT_QUOTES, 'UTF-8'); ?>">Reserve room <span aria-hidden="true">→</span></a><?php elseif ($isCustomer): ?><a class="room-book-link room-book-link-muted" href="#availability-form">Choose dates <span aria-hidden="true">↑</span></a><?php elseif (!$isLoggedIn): ?><a class="room-book-link" href="../auth/login.php?redirect=<?php echo rawurlencode($_SERVER['REQUEST_URI'] ?? 'customer/hotel-details.php?id=' . $hotelId); ?>">Sign in to reserve <span aria-hidden="true">→</span></a><?php else: ?><a class="room-book-link room-book-link-muted" href="<?php echo htmlspecialchars($dashboardUrl ?? '../index.php', ENT_QUOTES, 'UTF-8'); ?>">Go to dashboard <span aria-hidden="true">↗</span></a><?php endif; ?></div>
                                        <?php endforeach; ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="hotel-empty-state"><span>✦</span><strong>No rooms are currently marked available</strong><p>Try another hotel or contact this property to ask about upcoming availability.</p><a href="index.php">Explore other stays <span aria-hidden="true">→</span></a></div>
                    <?php endif; ?>
                </section>

                <section class="hotel-tab-panel" id="panel-location" role="tabpanel" aria-labelledby="tab-location" tabindex="0" hidden>
                    <div class="section-heading"><div><span class="section-kicker">FIND YOUR WAY</span><h2>Location</h2><p>Property address and directions.</p></div></div>
                    <div class="location-card"><div class="location-art" aria-hidden="true"><div class="location-ring"></div><span class="location-pin"><svg viewBox="0 0 24 24"><path d="M20 10c0 7-8 12-8 12S4 17 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span><span class="location-art-label">LUXESTAY DESTINATION</span></div><div class="location-details"><span class="section-kicker">PROPERTY ADDRESS</span><h3><?php echo htmlspecialchars($hotel['hotel_name'], ENT_QUOTES, 'UTF-8'); ?></h3><p><?php echo htmlspecialchars(implode(', ', array_filter([$hotel['address'] ?? '', $hotel['city'] ?? '', $hotel['country'] ?? ''])), ENT_QUOTES, 'UTF-8'); ?></p><a href="<?php echo htmlspecialchars($mapUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="property-button property-button-primary">Get directions <span aria-hidden="true">↗</span></a></div></div>
                </section>
            </div>

            <aside class="hotel-side-column" aria-label="Stay planning">
                <section class="availability-card" id="availability-form">
                    <div class="availability-heading"><span class="side-card-icon"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><div><span class="section-kicker">PLAN YOUR VISIT</span><h2>Your stay</h2></div></div>
                    <form action="hotel-details.php" method="GET" class="stay-date-form" id="stay-date-form">
                        <input type="hidden" name="id" value="<?php echo $hotelId; ?>">
                        <label for="stay-check-in">Check-in</label><input id="stay-check-in" type="date" name="check_in" value="<?php echo htmlspecialchars($checkIn, ENT_QUOTES, 'UTF-8'); ?>" min="<?php echo date('Y-m-d'); ?>" required>
                        <label for="stay-check-out">Check-out</label><input id="stay-check-out" type="date" name="check_out" value="<?php echo htmlspecialchars($checkOut, ENT_QUOTES, 'UTF-8'); ?>" min="<?php echo $checkIn ? htmlspecialchars(date('Y-m-d', strtotime($checkIn . ' +1 day')), ENT_QUOTES, 'UTF-8') : date('Y-m-d', strtotime('+1 day')); ?>" required>
                        <label for="stay-guests">Guests</label><select id="stay-guests" name="guests"><option value="1" <?php echo $guestCount === 1 ? 'selected' : ''; ?>>1 guest</option><option value="2" <?php echo $guestCount === 2 ? 'selected' : ''; ?>>2 guests</option><option value="3" <?php echo $guestCount === 3 ? 'selected' : ''; ?>>3 guests</option><option value="4" <?php echo $guestCount === 4 ? 'selected' : ''; ?>>4 guests</option><option value="5" <?php echo $guestCount >= 5 ? 'selected' : ''; ?>>5+ guests</option></select>
                        <button class="property-button property-button-primary stay-update-button" type="submit">Update stay details <span aria-hidden="true">→</span></button>
                    </form>
                    <p class="availability-note"><i></i> Room status is checked again when you reserve.</p>
                </section>

                <section class="nearby-card" aria-labelledby="nearby-heading">
                    <div class="nearby-heading"><div><span class="section-kicker">EXPLORE THE AREA</span><h2 id="nearby-heading">Nearby stays</h2></div><span><?php echo number_format(count($nearbyHotels)); ?></span></div>
                    <label class="nearby-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg><span class="visually-hidden">Search nearby hotels</span><input type="search" id="nearby-search" placeholder="Search hotels or locations"></label>
                    <div class="nearby-list" id="nearby-list">
                        <?php foreach ($nearbyHotels as $nearbyIndex => $nearbyHotel): ?>
                            <?php $nearbyId = (int) $nearbyHotel['hotel_id']; ?>
                            <a class="nearby-item <?php echo $nearbyId === $hotelId ? 'is-current' : ''; ?>" href="hotel-details.php?<?php echo htmlspecialchars(http_build_query(['id' => $nearbyId, 'check_in' => $checkIn, 'check_out' => $checkOut, 'guests' => $guestCount]), ENT_QUOTES, 'UTF-8'); ?>" data-nearby-hotel>
                                <span class="nearby-thumb nearby-thumb-<?php echo $nearbyIndex % 6; ?>" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7"/></svg></span>
                                <span class="nearby-info"><strong><?php echo htmlspecialchars($nearbyHotel['hotel_name'], ENT_QUOTES, 'UTF-8'); ?></strong><small><?php echo htmlspecialchars(implode(', ', array_filter([$nearbyHotel['city'] ?? '', $nearbyHotel['country'] ?? ''])), ENT_QUOTES, 'UTF-8'); ?></small><small><?php echo number_format((int) $nearbyHotel['total_rooms']); ?> rooms</small></span>
                                <span class="nearby-arrow" aria-hidden="true">↗</span>
                            </a>
                        <?php endforeach; ?>
                        <p class="nearby-no-results" hidden>No nearby hotels match your search.</p>
                    </div>
                </section>
            </aside>
        </div>
    </main>

    <footer class="account-footer"><div class="page-width"><a href="index.php">HMS</a><span>Thoughtful stays, beautifully found.</span><a href="#hotel-content">Back to hotel details</a></div></footer>
</body>
</html>

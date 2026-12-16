<?php
require_once 'includes/functions.php';
initSession();

$projectName = 'LUXESTAY';
$isLoggedIn = isLoggedIn();
$currentUser = $isLoggedIn ? getCurrentUser() : null;

// Only link to dashboards authorized by the current role. The customer portal
// lives at customer/index.php in this project (there is no customer/dashboard.php).
$dashboardUrl = null;
if ($isLoggedIn && is_array($currentUser)) {
    switch ($currentUser['role'] ?? '') {
        case 'admin':
            $dashboardUrl = 'admin/dashboard.php';
            break;
        case 'manager':
            $dashboardUrl = 'manager/dashboard.php';
            break;
        case 'customer':
            $dashboardUrl = 'customer/index.php';
            break;
    }
}

// Homepage counts are optional: keep the landing page available if the database
// is not configured, temporarily unavailable, or missing one of these tables.
$platformStats = [
    'hotels' => null,
    'rooms' => null,
    'reservations' => null,
];
try {
    $database = new Database();
    $connection = $database->getConnection();
    if ($connection !== null) {
        $counts = $connection->query(
            "SELECT
                (SELECT COUNT(*) FROM hotels) AS hotels,
                (SELECT COUNT(*) FROM rooms) AS rooms,
                (SELECT COUNT(*) FROM bookings) AS reservations"
        )->fetch(PDO::FETCH_ASSOC);
        if (is_array($counts)) {
            $platformStats = [
                'hotels' => (int) $counts['hotels'],
                'rooms' => (int) $counts['rooms'],
                'reservations' => (int) $counts['reservations'],
            ];
        }
    }
} catch (Throwable $exception) {
    // Do not block the public homepage for a non-essential statistics query.
    error_log('Homepage statistics unavailable: ' . $exception->getMessage());
}

function homepageStatValue($value) {
    return $value === null ? '—' : number_format($value);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="LUXESTAY brings hotel operations and tourism service integrations together through one intuitive management platform and REST API.">
    <meta name="theme-color" content="#080F1B">
    <title><?php echo htmlspecialchars($projectName, ENT_QUOTES, 'UTF-8'); ?> — Intelligent Hotel Management</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/homepage-variables.css">
    <link rel="stylesheet" href="assets/css/homepage.css">
    <script src="assets/js/homepage.js" defer></script>
    <script src="assets/js/theme-toggle.js" defer></script>
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header" id="top">
        <nav class="navbar container" aria-label="Main navigation">
            <a class="brand" href="index.php" aria-label="LUXESTAY home">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" fill="none"><path d="M5 25V12.5L16 5l11 7.5V25H5Z" stroke="currentColor" stroke-width="1.7"/><path d="M11 25v-7h10v7M11 13h.01M16 13h.01M21 13h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                </span>
                <span class="brand-copy"><strong>LUXESTAY</strong><small>HOTEL MANAGEMENT</small></span>
            </a>

            <button class="menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="primary-navigation">
                <span></span><span></span><span></span>
            </button>

            <div class="nav-panel" id="primary-navigation">
                <div class="nav-links">
                    <a class="nav-link" href="#top">Home</a>
                    <a class="nav-link" href="#features">Features</a>
                    <a class="nav-link" href="#roles">Hotel Management</a>
                    <a class="nav-link" href="#integration">REST API</a>
                    <a class="nav-link" href="testing/api-tester.html">API Testing</a>
                </div>
                <div class="nav-actions">
                    <?php if ($isLoggedIn && is_array($currentUser)): ?>
                        <details class="profile-menu">
                            <summary class="profile-trigger" aria-label="Open profile menu">
                                <span class="avatar" aria-hidden="true"><?php echo htmlspecialchars(strtoupper(substr($currentUser['full_name'] ?: 'U', 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="profile-copy">
                                    <strong><?php echo htmlspecialchars($currentUser['full_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <small><?php echo htmlspecialchars(ucfirst($currentUser['role']), ENT_QUOTES, 'UTF-8'); ?></small>
                                </span>
                                <svg class="chevron" viewBox="0 0 16 16" aria-hidden="true"><path d="m4 6 4 4 4-4"/></svg>
                            </summary>
                            <div class="profile-dropdown">
                                <span class="dropdown-label">SIGNED IN AS</span>
                                <strong><?php echo htmlspecialchars($currentUser['full_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                <span class="role-pill"><?php echo htmlspecialchars(ucfirst($currentUser['role']), ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php if ($dashboardUrl !== null): ?>
                                    <a class="dropdown-link" href="<?php echo htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8'); ?>">Go to Dashboard <span aria-hidden="true">↗</span></a>
                                <?php endif; ?>
                                <a class="dropdown-link dropdown-logout" href="auth/logout.php">Log out <span aria-hidden="true">→</span></a>
                            </div>
                        </details>
                        <?php if ($dashboardUrl !== null): ?>
                            <a class="button button-primary nav-dashboard" href="<?php echo htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8'); ?>">Dashboard <span aria-hidden="true">↗</span></a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a class="button button-quiet nav-login" href="auth/login.php">Log in</a>
                        <a class="button button-primary nav-register" href="auth/register.php">Create account <span aria-hidden="true">↗</span></a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <main id="main-content">
        <section class="hero" aria-labelledby="hero-title">
            <div class="hero-photo" aria-hidden="true"></div>
            <div class="hero-shade" aria-hidden="true"></div>
            <div class="hero-grid container">
                <div class="hero-content" data-reveal>
                    <div class="eyebrow"><span class="eyebrow-dot"></span> THE CONNECTED HOSPITALITY PLATFORM</div>
                    <h1 id="hero-title">Intelligent hotel management.<br><span>Seamless service integration.</span></h1>
                    <p class="hero-description">Manage hotels, rooms and reservations through one powerful platform. Connect your tourism services using our integrated REST API.</p>
                    <div class="hero-actions">
                        <?php if ($isLoggedIn && $dashboardUrl !== null): ?>
                            <a class="button button-primary button-large" href="<?php echo htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8'); ?>">Go to Dashboard <span aria-hidden="true">↗</span></a>
                            <a class="button button-glass button-large" href="#features">Explore features <span aria-hidden="true">↓</span></a>
                        <?php elseif ($isLoggedIn): ?>
                            <a class="button button-primary button-large" href="auth/logout.php">Sign out <span aria-hidden="true">→</span></a>
                            <a class="button button-glass button-large" href="#features">Explore features <span aria-hidden="true">↓</span></a>
                        <?php else: ?>
                            <a class="button button-primary button-large" href="auth/register.php">Get started <span aria-hidden="true">↗</span></a>
                            <a class="button button-glass button-large" href="#features">Explore features <span aria-hidden="true">↓</span></a>
                        <?php endif; ?>
                    </div>
                    <a class="api-indicator" href="api/index.php">
                        <span class="api-indicator-icon" aria-hidden="true">&lt;/&gt;</span>
                        <span><strong>REST API available</strong><small>HTTP · JSON · Ready to integrate</small></span>
                        <span class="indicator-arrow" aria-hidden="true">↗</span>
                    </a>
                </div>
                <div class="hero-visual" data-reveal data-reveal-delay="120">
                    <div class="visual-glow" aria-hidden="true"></div>
                    <div class="hospitality-frame">
                        <div class="frame-topline"><span class="frame-brand"><span class="mini-brand-mark">L</span> LUXESTAY <small>HOSPITALITY</small></span><span class="frame-live"><i></i> A PLACE TO UNWIND</span></div>
                        <div class="hospitality-photo">
                            <img src="https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&amp;fit=crop&amp;w=1200&amp;q=88" alt="Warm, elegant hotel room with a king bed and soft natural light" width="1200" height="900" fetchpriority="high">
                            <div class="photo-overlay"><span>YOUR NEXT STAY</span><strong>Arrive. Unwind.<br>Feel at home.</strong></div>
                        </div>
                    </div>
                    <div class="visual-caption"><span class="caption-icon" aria-hidden="true">✦</span><span><strong>Hospitality, thoughtfully managed</strong><small>Hotels · rooms · reservations</small></span><span class="caption-spark" aria-hidden="true">↗</span></div>
                </div>
            </div>
            <div class="hero-bottom container"><span>BUILT FOR MODERN HOSPITALITY</span><span class="hero-bottom-line"></span><a href="#platform">Discover the platform <span aria-hidden="true">↓</span></a></div>
        </section>

        <section class="stats-section section-pad" id="platform" aria-labelledby="stats-heading">
            <div class="container stats-layout">
                <div class="section-intro stats-intro" data-reveal>
                    <span class="section-kicker">A CLEARER VIEW</span>
                    <h2 id="stats-heading">Your operation,<br>at a glance.</h2>
                    <p>Current records from this platform. Counts are shown only when the database is available.</p>
                </div>
                <div class="stats-grid" data-reveal data-reveal-delay="100">
                    <article class="stat-card"><span class="stat-icon stat-blue" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7M8 10h.01M12 10h.01M16 10h.01"/></svg></span><span class="stat-value"><?php echo htmlspecialchars(homepageStatValue($platformStats['hotels']), ENT_QUOTES, 'UTF-8'); ?></span><span class="stat-label">Hotels</span><small><?php echo $platformStats['hotels'] === null ? 'Live data unavailable' : 'Records in the platform'; ?></small></article>
                    <article class="stat-card"><span class="stat-icon stat-gold" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 20V9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v11M2 20h20M6 7V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2M7 12h10M7 16h10"/></svg></span><span class="stat-value"><?php echo htmlspecialchars(homepageStatValue($platformStats['rooms']), ENT_QUOTES, 'UTF-8'); ?></span><span class="stat-label">Rooms</span><small><?php echo $platformStats['rooms'] === null ? 'Live data unavailable' : 'Records in the platform'; ?></small></article>
                    <article class="stat-card"><span class="stat-icon stat-green" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h7"/></svg></span><span class="stat-value"><?php echo htmlspecialchars(homepageStatValue($platformStats['reservations']), ENT_QUOTES, 'UTF-8'); ?></span><span class="stat-label">Reservations</span><small><?php echo $platformStats['reservations'] === null ? 'Live data unavailable' : 'Records in the platform'; ?></small></article>
                    <article class="stat-card stat-card-muted"><span class="stat-icon stat-violet" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8M3.6 15h16.8M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/></svg></span><span class="stat-value stat-value-label">Not tracked</span><span class="stat-label">Connected services</span><small>External links aren't reported</small></article>
                </div>
            </div>
        </section>

        <section class="features-section section-pad" id="features" aria-labelledby="features-heading">
            <div class="container">
                <div class="section-heading" data-reveal><div><span class="section-kicker">THE PLATFORM</span><h2 id="features-heading">Everything you need to run<br><span>hospitality, beautifully.</span></h2></div><p>Purpose-built tools bring your core hotel workflows together, with an API designed to make future integrations straightforward.</p></div>
                <div class="feature-grid">
                    <article class="feature-card" data-reveal><span class="feature-icon icon-blue"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7M8 10h.01M12 10h.01M16 10h.01"/></svg></span><span class="feature-index">01 / PROPERTY</span><h3>Hotel management</h3><p>Manage hotel information, locations and amenities in one clear, consistent workspace.</p><a class="card-link" href="#roles">Explore capabilities <span aria-hidden="true">↗</span></a></article>
                    <article class="feature-card" data-reveal data-reveal-delay="60"><span class="feature-icon icon-gold"><svg viewBox="0 0 24 24"><path d="M3 20V9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v11M2 20h20M6 7V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2M7 12h10M7 16h10"/></svg></span><span class="feature-index">02 / INVENTORY</span><h3>Room management</h3><p>Organize room types, capacity, pricing and availability with practical operational controls.</p><a class="card-link" href="#roles">Explore capabilities <span aria-hidden="true">↗</span></a></article>
                    <article class="feature-card" data-reveal data-reveal-delay="120"><span class="feature-icon icon-green"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h7"/></svg></span><span class="feature-index">03 / GUEST JOURNEY</span><h3>Reservation management</h3><p>Handle reservations and booking history while keeping guest stays organized.</p><a class="card-link" href="#roles">Explore capabilities <span aria-hidden="true">↗</span></a></article>
                    <article class="feature-card" data-reveal data-reveal-delay="180"><span class="feature-icon icon-violet"><svg viewBox="0 0 24 24"><path d="M8 8 4 12l4 4M16 8l4 4-4 4M14 4l-4 16"/></svg></span><span class="feature-index">04 / CONNECTIVITY</span><h3>REST API integration</h3><p>Let tourism projects retrieve hotel information and make authorized HTTP requests.</p><a class="card-link" href="api/index.php">View API documentation <span aria-hidden="true">↗</span></a></article>
                    <article class="feature-card" data-reveal data-reveal-delay="240"><span class="feature-icon icon-blue"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM20 8v6M23 11h-6"/></svg></span><span class="feature-index">05 / PERMISSIONS</span><h3>Role-based access</h3><p>Give Admins, Managers and Customers the appropriate access for their responsibilities.</p><a class="card-link" href="#roles">Meet the roles <span aria-hidden="true">↗</span></a></article>
                    <article class="feature-card" data-reveal data-reveal-delay="300"><span class="feature-icon icon-gold"><svg viewBox="0 0 24 24"><path d="M3 3v18h18M7 14l4-4 4 3 6-7M17 6h4v4"/></svg></span><span class="feature-index">06 / OVERSIGHT</span><h3>Reports &amp; analytics</h3><p>Monitor hotel operations and reservation statistics through role-appropriate dashboards.</p><a class="card-link" href="#how-it-works">See how it works <span aria-hidden="true">↗</span></a></article>
                </div>
            </div>
        </section>

        <section class="workflow-section section-pad" id="how-it-works" aria-labelledby="workflow-heading">
            <div class="container">
                <div class="section-heading section-heading-centered" data-reveal><div><span class="section-kicker">A SIMPLE FOUNDATION</span><h2 id="workflow-heading">From setup to service,<br><span>step by step.</span></h2></div><p>A practical path for your team and the tourism services you choose to integrate.</p></div>
                <div class="workflow-track">
                    <article class="workflow-step" data-reveal><span class="step-number">01</span><span class="step-icon"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM20 8v6M23 11h-6"/></svg></span><h3>Register or log in</h3><p>Access the platform with an account suited to your role.</p></article>
                    <article class="workflow-step" data-reveal data-reveal-delay="80"><span class="step-number">02</span><span class="step-icon"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7"/></svg></span><h3>Manage hotels &amp; rooms</h3><p>Organize your property details, room inventory and reservations.</p></article>
                    <article class="workflow-step" data-reveal data-reveal-delay="160"><span class="step-number">03</span><span class="step-icon"><svg viewBox="0 0 24 24"><path d="M8 8 4 12l4 4M16 8l4 4-4 4M14 4l-4 16"/></svg></span><h3>Expose services via API</h3><p>Make hotel service information available through HTTP and JSON endpoints.</p></article>
                    <article class="workflow-step" data-reveal data-reveal-delay="240"><span class="step-number">04</span><span class="step-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18"/></svg></span><h3>Connect tourism projects</h3><p>Other services can consume the API when their integration is configured.</p></article>
                </div>
            </div>
        </section>

        <section class="integration-section section-pad" id="integration" aria-labelledby="integration-heading">
            <div class="container integration-layout">
                <div class="integration-copy" data-reveal><span class="section-kicker">OPEN BY DESIGN</span><h2 id="integration-heading">One service.<br><span>A connected journey.</span></h2><p>LUXESTAY is the Hotel Management Service within a broader tourism ecosystem. Its REST API provides an HTTP and JSON integration surface for other projects.</p><div class="protocol-line"><span class="protocol-dot"></span><strong>HTTP</strong><span>+</span><strong>JSON</strong><span class="protocol-divider"></span><span>API endpoints available</span></div><div class="integration-actions"><a class="button button-primary" href="api/index.php">API documentation <span aria-hidden="true">↗</span></a><a class="button button-outline" href="testing/api-tester.html">Open API tester <span aria-hidden="true">↗</span></a></div><p class="integration-note"><span aria-hidden="true">ⓘ</span> The diagram shows potential integration points. It does not imply that external services are currently connected.</p></div>
                <div class="ecosystem" data-reveal data-reveal-delay="120" aria-label="Hotel API integration architecture diagram">
                    <div class="ecosystem-topline"><span>TOURISM SERVICE ECOSYSTEM</span><span class="ecosystem-status"><i></i> INTEGRATION READY</span></div>
                    <div class="ecosystem-map">
                        <div class="service-column">
                            <article class="service-node"><span class="service-symbol symbol-tour"><svg viewBox="0 0 24 24"><path d="m3 11 9-8 9 8M5 10v10h14V10M9 20v-6h6v6"/></svg></span><span><strong>Tour Management</strong><small>External service</small></span><span class="external-tag">SERVICE</span></article>
                            <article class="service-node service-node-active"><span class="service-symbol symbol-hotel"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7M8 10h.01M12 10h.01M16 10h.01"/></svg></span><span><strong>Hotel Management</strong><small>LUXESTAY · REST API</small></span><span class="api-tag">THIS SERVICE</span></article>
                            <article class="service-node"><span class="service-symbol symbol-food"><svg viewBox="0 0 24 24"><path d="M7 3v7M4 3v4a3 3 0 0 0 6 0V3M7 10v11M16 3v18M16 3c3 2 4 5 4 8h-4"/></svg></span><span><strong>Restaurant Management</strong><small>External service</small></span><span class="external-tag">SERVICE</span></article>
                            <article class="service-node"><span class="service-symbol symbol-taxi"><svg viewBox="0 0 24 24"><path d="m5 11 1.5-5h11l1.5 5M3 17v-4l2-2h14l2 2v4M5 17v2M19 17v2M6 14h.01M18 14h.01M9 6V3h6v3"/></svg></span><span><strong>Taxi Service</strong><small>External service</small></span><span class="external-tag">SERVICE</span></article>
                        </div>
                        <div class="connection-column" aria-hidden="true"><span class="connection-line line-one"></span><span class="connection-line line-two"></span><span class="connection-line line-three"></span><span class="connection-line line-four"></span><span class="connection-hub"><i></i><i></i><i></i><i></i></span></div>
                        <div class="api-endpoint-card"><div class="endpoint-orbit orbit-one"></div><div class="endpoint-orbit orbit-two"></div><span class="endpoint-icon"><svg viewBox="0 0 24 24"><path d="M8 8 4 12l4 4M16 8l4 4-4 4M14 4l-4 16"/></svg></span><span class="endpoint-label">SERVICE INTERFACE</span><strong>REST API</strong><span class="endpoint-protocol">HTTP <i></i> JSON</span><a href="api/index.php" aria-label="Read the API documentation">Explore endpoints <span aria-hidden="true">↗</span></a></div>
                    </div>
                    <div class="ecosystem-foot"><span class="legend-dot"></span> API interface available <span class="legend-dash"></span> External integrations not confirmed</div>
                </div>
            </div>
        </section>

        <section class="roles-section section-pad" id="roles" aria-labelledby="roles-heading">
            <div class="container">
                <div class="section-heading" data-reveal><div><span class="section-kicker">BUILT AROUND YOUR TEAM</span><h2 id="roles-heading">The right tools<br><span>for every role.</span></h2></div><p>Role-based access keeps essential workflows clear for the people who use them.</p></div>
                <div class="role-grid">
                    <article class="role-card" data-reveal><div class="role-heading"><span class="role-icon role-admin"><svg viewBox="0 0 24 24"><path d="M12 3 20 7v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4Z"/><path d="m9 12 2 2 4-4"/></svg></span><span class="role-level">01 / PLATFORM</span></div><h3>Admin</h3><p>Platform-wide visibility and control.</p><ul><li>Manage users</li><li>Manage hotels</li><li>View system statistics</li><li>Manage the platform</li></ul></article>
                    <article class="role-card role-card-featured" data-reveal data-reveal-delay="90"><div class="role-heading"><span class="role-icon role-manager"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7M8 10h.01M12 10h.01M16 10h.01"/></svg></span><span class="role-level">02 / OPERATIONS</span></div><h3>Manager</h3><p>Day-to-day property operations.</p><ul><li>Manage hotels</li><li>Manage rooms</li><li>Manage reservations</li><li>Monitor availability</li></ul></article>
                    <article class="role-card" data-reveal data-reveal-delay="180"><div class="role-heading"><span class="role-icon role-customer"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span><span class="role-level">03 / GUEST</span></div><h3>Customer</h3><p>A straightforward hotel booking experience.</p><ul><li>Browse hotels</li><li>Search rooms</li><li>Reserve rooms</li><li>View bookings</li></ul></article>
                </div>
            </div>
        </section>

        <section class="cta-section" aria-labelledby="cta-heading">
            <div class="cta-glow" aria-hidden="true"></div>
            <div class="container cta-content" data-reveal><span class="section-kicker">HOSPITALITY, IN GOOD HANDS</span><h2 id="cta-heading">Start managing your<br><span>hotel services today.</span></h2><p>Bring your property operations together and make room for a better-connected guest experience.</p><div class="cta-actions">
                <?php if ($isLoggedIn && $dashboardUrl !== null): ?>
                    <a class="button button-primary button-large" href="<?php echo htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8'); ?>">Go to Dashboard <span aria-hidden="true">↗</span></a>
                <?php elseif ($isLoggedIn): ?>
                    <a class="button button-primary button-large" href="auth/logout.php">Sign out <span aria-hidden="true">→</span></a>
                <?php else: ?>
                    <a class="button button-primary button-large" href="auth/register.php">Create an account <span aria-hidden="true">↗</span></a>
                    <a class="button button-outline button-large" href="auth/login.php">Log in <span aria-hidden="true">→</span></a>
                <?php endif; ?>
            </div></div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-main">
            <div class="footer-brand-column"><a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M5 25V12.5L16 5l11 7.5V25H5Z" stroke="currentColor" stroke-width="1.7"/><path d="M11 25v-7h10v7M11 13h.01M16 13h.01M21 13h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><span class="brand-copy"><strong>LUXESTAY</strong><small>HOTEL MANAGEMENT</small></span></a><p>A considered platform for hotel operations and service integration.</p></div>
            <div class="footer-column"><h2>Explore</h2><a href="#features">Features</a><a href="#roles">Hotel Management</a><a href="#how-it-works">How it works</a></div>
            <div class="footer-column"><h2>Developers</h2><a href="api/index.php">API documentation</a><a href="testing/api-tester.html">API testing</a><a href="#integration">Integrations</a></div>
            <div class="footer-column"><h2>Account</h2><?php if ($isLoggedIn && $dashboardUrl !== null): ?><a href="<?php echo htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8'); ?>">Go to Dashboard</a><a href="auth/logout.php">Log out</a><?php else: ?><a href="auth/login.php">Log in</a><a href="auth/register.php">Create account</a><?php endif; ?></div>
        </div>
        <div class="container footer-bottom"><span>© <?php echo date('Y'); ?> <?php echo htmlspecialchars($projectName, ENT_QUOTES, 'UTF-8'); ?>. All rights reserved.</span><a href="#top">Back to top <span aria-hidden="true">↑</span></a></div>
    </footer>
</body>
</html>

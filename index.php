<?php
require_once 'includes/functions.php';
initSession();

$projectName = 'HMS';
$isLoggedIn = isLoggedIn();
$currentUser = $isLoggedIn ? getCurrentUser() : null;

// Only link to dashboards authorized by the current role.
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

// Homepage statistics from database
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
    error_log('Homepage statistics unavailable: ' . $exception->getMessage());
}

function formatStat($value) {
    return $value === null ? '—' : number_format($value);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="HMS - Hotel Management System. Manage hotels, rooms, and reservations through one powerful platform with integrated REST API.">
    <meta name="theme-color" content="#080F1B">
    <title><?php echo htmlspecialchars($projectName, ENT_QUOTES, 'UTF-8'); ?> - Hotel Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/hms-homepage.css">
    <style>
        .hero-foreground-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            pointer-events: none;
        }
        .foreground-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: brightness(0.6);
        }
        .hero-text {
            position: relative;
            z-index: 2;
        }
    </style>
    <script src="assets/js/hms-homepage.js" defer></script>
</head>
<body>
    <!-- Navigation Bar -->
    <header class="navbar" id="navbar">
        <div class="container navbar-content">
            <a href="index.php" class="logo">
                <div class="logo-icon">
                    <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="8" y="12" width="32" height="28" rx="3" stroke="currentColor" stroke-width="1.5"/>
                        <path d="M24 12V6M18 12V6M30 12V6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <path d="M8 20h32" stroke="currentColor" stroke-width="1.5"/>
                        <path d="M18 28h-6v8M24 28h-2v8M30 28h6v8" stroke="currentColor" stroke-width="1.5"/>
                        <path d="M24 15L18 20l6 5l6-5-6-5Z" fill="currentColor" opacity="0.8"/>
                    </svg>
                </div>
                <div class="logo-text">
                    <strong>HMS</strong>
                    <span>Hotel Management</span>
                </div>
            </a>

            <button class="mobile-menu-toggle" id="menuToggle" aria-label="Toggle menu">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <nav class="nav-menu" id="navMenu">
                <ul class="nav-links">
                    <li><a href="#home">Home</a></li>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#how-it-works">How It Works</a></li>
                </ul>

                <div class="nav-auth">
                    <?php if ($isLoggedIn && is_array($currentUser)): ?>
                        <div class="user-menu">
                            <div class="user-info">
                                <div class="avatar"><?php echo htmlspecialchars(strtoupper(substr($currentUser['full_name'] ?: 'U', 0, 1)), ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="user-details">
                                    <strong><?php echo htmlspecialchars($currentUser['full_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span><?php echo htmlspecialchars(ucfirst($currentUser['role']), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </div>
                            <?php if ($dashboardUrl !== null): ?>
                                <a href="<?php echo htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-primary">Dashboard</a>
                            <?php endif; ?>
                            <a href="auth/logout.php" class="btn btn-secondary">Logout</a>
                        </div>
                    <?php else: ?>
                        <a href="auth/login.php" class="btn btn-secondary">Login</a>
                        <a href="auth/register.php" class="btn btn-primary">Register</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-background">
            <div class="hero-overlay"></div>
            <img src="https://images.unsplash.com/photo-1631049307038-da5ec5d128c2?auto=format&fit=crop&w=1600&q=80" alt="Luxury Hotel Lobby" class="hero-image">
        </div>
        <div class="container">
            <div class="hero-text">
                <h1 class="hero-title">Hotel Management<br><span class="highlight">Simplified</span></h1>
                <p class="hero-subtitle">Manage hotels, rooms, and reservations from one powerful platform. Integrate seamlessly with the tourism ecosystem using our REST API.</p>
                <div class="hero-buttons">
                    <?php if ($isLoggedIn && $dashboardUrl !== null): ?>
                        <a href="<?php echo htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-primary btn-large">Go to Dashboard</a>
                        <a href="#features" class="btn btn-outline btn-large">Explore Features</a>
                    <?php else: ?>
                        <a href="auth/register.php" class="btn btn-primary btn-large">Get Started</a>
                        <a href="#features" class="btn btn-outline btn-large">Learn More</a>
                    <?php endif; ?>
                </div>
                <div class="hero-badge">
                    <span class="badge-icon">⚡</span>
                    <span>REST API Ready • Fully Featured • Production Ready</span>
                </div>
            </div>

            <div class="hero-visual hero-side-image">
                <div class="dashboard-preview">
                    <div class="preview-header">
                        <span class="preview-dot"></span>
                        <span class="preview-dot"></span>
                        <span class="preview-dot"></span>
                        <span class="preview-title">HMS Dashboard</span>
                    </div>
                    <img src="assets/images/hotels/Screenshot%202026-12-15%20172823.png" alt="Hotel management dashboard screenshot" loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="stats-section" id="stats">
        <div class="container">
            <h2 class="section-title">Platform Statistics</h2>
            <p class="section-subtitle">Real-time data from your hotel management operations</p>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon hotel-icon">🏨</div>
                    <div class="stat-info">
                        <span class="stat-number"><?php echo htmlspecialchars(formatStat($platformStats['hotels']), ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="stat-label">Hotels</span>
                        <p class="stat-desc">Managed properties</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon room-icon">🛏️</div>
                    <div class="stat-info">
                        <span class="stat-number"><?php echo htmlspecialchars(formatStat($platformStats['rooms']), ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="stat-label">Rooms</span>
                        <p class="stat-desc">Total inventory</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon booking-icon">📅</div>
                    <div class="stat-info">
                        <span class="stat-number"><?php echo htmlspecialchars(formatStat($platformStats['reservations']), ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="stat-label">Reservations</span>
                        <p class="stat-desc">Bookings made</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon api-icon">🔌</div>
                    <div class="stat-info">
                        <span class="stat-number">∞</span>
                        <span class="stat-label">API Calls</span>
                        <p class="stat-desc">Unlimited potential</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="container">
            <h2 class="section-title">Powerful Features</h2>
            <p class="section-subtitle">Everything you need to manage hotel operations efficiently</p>
            
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">🏢</div>
                    <h3>Hotel Management</h3>
                    <p>Create, update, and manage hotel properties with detailed information, amenities, and facilities.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">🛎️</div>
                    <h3>Room Management</h3>
                    <p>Organize room types, pricing, availability, and capacity with ease. Real-time inventory control.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">📋</div>
                    <h3>Reservation System</h3>
                    <p>Handle bookings, check-ins, check-outs, and guest management all in one place.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">🔗</div>
                    <h3>REST API Integration</h3>
                    <p>Connect with other tourism services through our powerful REST API. HTTP + JSON ready.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">🔐</div>
                    <h3>Role-Based Access</h3>
                    <p>Admin, Manager, and Customer roles with granular permission controls for security.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">📊</div>
                    <h3>Reports & Analytics</h3>
                    <p>Monitor operations, track reservations, and analyze hotel performance with detailed reports.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="how-it-works" id="how-it-works">
        <div class="container">
            <h2 class="section-title">How It Works</h2>
            <p class="section-subtitle">From setup to managing your complete hotel operations</p>
            
            <div class="workflow-steps">
                <div class="workflow-step">
                    <div class="step-top">
                        <div class="step-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
                        <div class="step-number">01</div>
                    </div>
                    <h3>Register &amp; Login</h3>
                    <p>Create your account and log in with your designated role (Admin, Manager, or Customer).</p>
                </div>

                <div class="workflow-step">
                    <div class="step-top">
                        <div class="step-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-7h6v7"/><path d="M9 11h.01M15 11h.01"/></svg></div>
                        <div class="step-number">02</div>
                    </div>
                    <h3>Setup Hotels</h3>
                    <p>Add your hotel properties, configure rooms, amenities, and pricing details.</p>
                </div>

                <div class="workflow-step">
                    <div class="step-top">
                        <div class="step-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg></div>
                        <div class="step-number">03</div>
                    </div>
                    <h3>Enable API</h3>
                    <p>Expose your hotel services through REST API for integration with other systems.</p>
                </div>

                <div class="workflow-step">
                    <div class="step-top">
                        <div class="step-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 10.5 6.8-4"/><path d="m8.6 13.5 6.8 4"/></svg></div>
                        <div class="step-number">04</div>
                    </div>
                    <h3>Connect Services</h3>
                    <p>Integrate with tour management, restaurant, and taxi services seamlessly.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Integration Section -->
    <section class="integration" id="integration">
        <div class="container">
            <h2 class="section-title">Tourism Ecosystem Integration</h2>
            <p class="section-subtitle">HMS connects with multiple tourism services through REST API</p>
            
            <div class="ecosystem-diagram">
                <div class="ecosystem-service">
                    <div class="service-icon tour">🎫</div>
                    <span class="service-name">Tour Management</span>
                    <span class="service-type">External Service</span>
                </div>

                <div class="ecosystem-connection">
                    <span class="connection-line"></span>
                    <span class="connection-dot"></span>
                </div>

                <div class="ecosystem-service active">
                    <div class="service-icon hotel">🏨</div>
                    <span class="service-name">HMS</span>
                    <span class="service-type">Hotel Management</span>
                </div>

                <div class="ecosystem-connection">
                    <span class="connection-line"></span>
                    <span class="connection-dot"></span>
                </div>

                <div class="ecosystem-service">
                    <div class="service-icon restaurant">🍽️</div>
                    <span class="service-name">Restaurant Management</span>
                    <span class="service-type">External Service</span>
                </div>

                <div class="ecosystem-connection">
                    <span class="connection-line"></span>
                    <span class="connection-dot"></span>
                </div>

                <div class="ecosystem-service">
                    <div class="service-icon taxi">🚕</div>
                    <span class="service-name">Taxi Service</span>
                    <span class="service-type">External Service</span>
                </div>
            </div>

            <div class="api-info">
                <div class="api-protocol">
                    <span class="protocol-badge">HTTP</span>
                    <span class="protocol-plus">+</span>
                    <span class="protocol-badge">JSON</span>
                </div>
                <p>REST API endpoints available for integration</p>
            </div>
        </div>
    </section>

    <!-- Why Choose HMS Section -->
    <section class="why-section" id="why-hms">
        <div class="container">
            <div class="why-heading">
                <span class="why-kicker">WHY HMS</span>
                <h2 class="section-title">Built for modern hospitality operations</h2>
                <p class="section-subtitle">One platform for hotel teams, guests, and connected tourism services.</p>
            </div>

            <div class="why-grid">
                <article class="why-card">
                    <div class="why-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg></div>
                    <h3>Secure by design</h3>
                    <p>Role-based access keeps hotel data controlled across admin, manager, and customer workflows.</p>
                </article>

                <article class="why-card">
                    <div class="why-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg></div>
                    <h3>Real-time operations</h3>
                    <p>Monitor rooms, bookings, availability, and hotel activity from one live dashboard.</p>
                </article>

                <article class="why-card">
                    <div class="why-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg></div>
                    <h3>API-first platform</h3>
                    <p>Expose hotel inventory and reservations through REST endpoints for partner services.</p>
                </article>

                <article class="why-card">
                    <div class="why-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-7h6v7"/></svg></div>
                    <h3>Built for hotels</h3>
                    <p>Manage properties, rates, guests, and reservations in one focused hospitality workflow.</p>
                </article>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container cta-content">
            <h2>Ready to Transform Your Hotel Management?</h2>
            <p>Start managing your hotel operations with HMS today</p>
            <div class="cta-buttons">
                <?php if ($isLoggedIn && $dashboardUrl !== null): ?>
                    <a href="<?php echo htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-primary btn-large">Go to Dashboard</a>
                <?php else: ?>
                    <a href="auth/register.php" class="btn btn-primary btn-large">Create Account</a>
                    <a href="auth/login.php" class="btn btn-secondary btn-large">Already have an account?</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container footer-content">
            <div class="footer-section">
                <div class="footer-logo">
                    <div class="logo-icon">
                        <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect x="8" y="12" width="32" height="28" rx="3" stroke="currentColor" stroke-width="1.5"/>
                            <path d="M24 12V6M18 12V6M30 12V6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            <path d="M8 20h32" stroke="currentColor" stroke-width="1.5"/>
                            <path d="M18 28h-6v8M24 28h-2v8M30 28h6v8" stroke="currentColor" stroke-width="1.5"/>
                            <path d="M24 15L18 20l6 5l6-5-6-5Z" fill="currentColor" opacity="0.8"/>
                        </svg>
                    </div>
                    <strong>HMS</strong>
                </div>
                <p>A complete hotel management platform for modern hospitality operations.</p>
            </div>

            <div class="footer-section">
                <h4>Product</h4>
                <ul>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#how-it-works">How It Works</a></li>
                    <li><a href="#integration">Integration</a></li>
                </ul>
            </div>

            <div class="footer-section">
                <h4>Account</h4>
                <ul>
                    <?php if ($isLoggedIn && $dashboardUrl !== null): ?>
                        <li><a href="<?php echo htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8'); ?>">Dashboard</a></li>
                        <li><a href="auth/logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="auth/login.php">Login</a></li>
                        <li><a href="auth/register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($projectName, ENT_QUOTES, 'UTF-8'); ?>. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>

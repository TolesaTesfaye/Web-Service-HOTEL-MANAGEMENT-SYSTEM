<?php
require_once '../config/database.php';
require_once '../classes/User.php';
require_once '../includes/functions.php';

initSession();

// If already logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    redirectByRole();
}

$error = '';
$success = '';

// Check for flash messages
$flash = getFlashMessage();
if ($flash) {
    if ($flash['type'] === 'success') {
        $success = $flash['message'];
    } else {
        $error = $flash['message'];
    }
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        try {
            $user = new User();
            $userData = $user->login($username, $password);
            
            if ($userData) {
                // Set session variables
                $_SESSION['user_id'] = $userData['user_id'];
                $_SESSION['username'] = $userData['username'];
                $_SESSION['role'] = $userData['role'];
                $_SESSION['full_name'] = $userData['full_name'];
                $_SESSION['email'] = $userData['email'];
                
                // Log the login activity
                logActivity($userData['user_id'], 'LOGIN', 'User logged in successfully');
                
                // Redirect based on role
                redirectByRole();
            } else {
                $error = 'Invalid username or password.';
            }
        } catch (Exception $e) {
            $error = 'Login failed. Please try again later.';
            error_log("Login error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#080F1B">
    <meta name="description" content="Sign in to LUXESTAY to manage hotels, rooms and reservations.">
    <title>Sign in — LUXESTAY</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/auth.css">
    <script src="../assets/js/auth.js" defer></script>
    <script src="../assets/js/theme-toggle.js" defer></script>
</head>
<body>
    <main class="auth-page">
        <section class="auth-shell" aria-label="LUXESTAY sign in">
            <aside class="brand-panel" aria-labelledby="brand-heading">
                <div class="brand-image" aria-hidden="true"></div>
                <div class="brand-overlay" aria-hidden="true"></div>
                <a class="brand-lockup" href="../index.php" aria-label="LUXESTAY home">
                    <span class="brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 32 32" fill="none"><path d="M5 25V12.5L16 5l11 7.5V25H5Z"/><path d="M11 25v-7h10v7M11 13h.01M16 13h.01M21 13h.01"/></svg>
                    </span>
                    <span class="brand-name"><strong>LUXESTAY</strong><small>HOTEL MANAGEMENT</small></span>
                </a>

                <div class="brand-content">
                    <span class="brand-kicker"><i></i> HOSPITALITY, IN HARMONY</span>
                    <h1 id="brand-heading">A more considered<br><span>way to stay.</span></h1>
                    <p>One calm, connected workspace for the people and places that make every stay memorable.</p>
                    <ul class="feature-list">
                        <li>
                            <span class="feature-icon feature-blue" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7M8 10h.01M12 10h.01M16 10h.01"/></svg></span>
                            <span><strong>Smart hotel management</strong><small>Properties, details and amenities in one place</small></span>
                        </li>
                        <li>
                            <span class="feature-icon feature-gold" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h7"/></svg></span>
                            <span><strong>Reservation management</strong><small>Keep bookings organized throughout each stay</small></span>
                        </li>
                        <li>
                            <span class="feature-icon feature-green" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 20V9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v11M2 20h20M6 7V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2M7 12h10M7 16h10"/></svg></span>
                            <span><strong>Room availability</strong><small>See room status and availability at a glance</small></span>
                        </li>
                    </ul>
                </div>
                <div class="brand-footer"><span>THOUGHTFULLY MADE FOR HOSPITALITY</span><span class="brand-footer-line"></span><span>EST. LUXESTAY</span></div>
            </aside>

            <section class="form-panel" aria-labelledby="login-heading">
                <div class="form-panel-top"><span class="secure-label"><span class="secure-dot"></span> SECURE PORTAL</span><a class="top-home-link" href="../index.php"><span aria-hidden="true">←</span> Homepage</a></div>
                <div class="form-content">
                    <div class="form-emblem" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 3 19 6v5c0 4.5-2.8 7.5-7 10-4.2-2.5-7-5.5-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                    </div>
                    <div class="login-heading">
                        <span class="form-eyebrow">WELCOME TO LUXESTAY</span>
                        <h2 id="login-heading">Welcome back<span>.</span></h2>
                        <p>Sign in to continue to your hotel management workspace.</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-error" role="alert" aria-live="assertive">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                            <span><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success" role="status" aria-live="polite">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg>
                            <span><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    <?php endif; ?>

                    <form class="login-form" method="POST" action="" novalidate>
                        <div class="form-field">
                            <label for="username">Username or email</label>
                            <div class="input-wrap">
                                <span class="input-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
                                <input type="text" id="username" name="username" required autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Enter your username or email" value="<?php echo htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="username-hint">
                            </div>
                            <span class="field-hint" id="username-hint">Use the username or email linked to your account.</span>
                        </div>

                        <div class="form-field">
                            <div class="label-row"><label for="password">Password</label></div>
                            <div class="input-wrap password-wrap">
                                <span class="input-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg></span>
                                <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
                                <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="password">
                                    <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9M6.2 6.2C3.5 8.1 2 12 2 12s3.5 7 10 7a10.5 10.5 0 0 0 4.1-.8"/></svg>
                                </button>
                            </div>
                        </div>

                        <button class="submit-button" type="submit">
                            <span class="submit-label">Sign in to your account</span>
                            <svg class="submit-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            <span class="submit-spinner" aria-hidden="true"></span>
                        </button>
                    </form>

                    <div class="register-prompt"><span>New to LUXESTAY?</span> <a href="register.php">Create an account <span aria-hidden="true">↗</span></a></div>
                    <div class="form-divider"><span></span><i>OR</i><span></span></div>
                    <a class="back-home-link" href="../index.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg> Back to homepage</a>
                </div>
                <div class="form-panel-footer"><span>© <?php echo date('Y'); ?> LUXESTAY</span><span>YOUR HOSPITALITY, IN GOOD HANDS</span></div>
            </section>
        </section>
    </main>
</body>
</html>

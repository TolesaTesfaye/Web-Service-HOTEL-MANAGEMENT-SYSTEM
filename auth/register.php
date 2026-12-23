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

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $fullName = sanitizeInput($_POST['full_name'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    
    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($fullName)) {
        $error = 'Please fill in all required fields.';
    } elseif (!isValidEmail($email)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($username) < 3) {
        $error = 'Username must be at least 3 characters long.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (!empty($phone) && !isValidPhone($phone)) {
        $error = 'Please enter a valid Ethiopian phone number.';
    } else {
        try {
            $user = new User();
            
            // Check if username already exists
            if ($user->usernameExists($username)) {
                $error = 'Username already taken. Please choose another.';
            } 
            // Check if email already exists
            elseif ($user->emailExists($email)) {
                $error = 'Email already registered. Please use another or login.';
            } 
            // Create the user
            else {
                $userData = [
                    'username' => $username,
                    'email' => $email,
                    'password' => $password,
                    'full_name' => $fullName,
                    'phone' => $phone,
                    'role' => 'customer' // Default role for registration
                ];
                
                $userId = $user->create($userData);
                
                if ($userId) {
                    setFlashMessage('success', 'Registration successful! Please login with your credentials.');
                    header('Location: login.php');
                    exit();
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        } catch (Exception $e) {
            $error = 'Registration failed. Please try again later.';
            error_log("Registration error: " . $e->getMessage());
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
    <meta name="description" content="Create your HMS account to discover hotels and manage your reservations.">
    <title>Create an account — HMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/auth.css">
    <script src="../assets/js/auth.js" defer></script>
</head>
<body>
    <main class="auth-page">
        <div class="auth-shell register-shell">
            <aside class="brand-panel">
                <a class="brand-lockup" href="../index.php" aria-label="HMS home">
                    <span class="brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect x="8" y="12" width="32" height="28" rx="3" stroke="currentColor" stroke-width="1.5"/>
                            <path d="M24 12V6M18 12V6M30 12V6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            <path d="M8 20h32" stroke="currentColor" stroke-width="1.5"/>
                            <path d="M18 28h-6v8M24 28h-2v8M30 28h6v8" stroke="currentColor" stroke-width="1.5"/>
                            <path d="M24 15L18 20l6 5l6-5-6-5Z" fill="currentColor" opacity="0.8"/>
                        </svg>
                    </span>
                    <span class="brand-name"><strong>HMS</strong><small>HOTEL MANAGEMENT</small></span>
                </a>

                <div class="brand-content">
                    <span class="brand-kicker"><i></i> PREMIUM HOTEL MANAGEMENT</span>
                    <h1>Run your hotel<br><span>beautifully.</span></h1>
                    <p>Manage properties, rooms, reservations, and guest operations from one elegant workspace.</p>
                    <ul class="feature-list">
                        <li>
                            <span class="feature-icon feature-blue"><svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg></span>
                            <span><strong>Live operations</strong><small>Rooms, bookings and availability in one view.</small></span>
                        </li>
                        <li>
                            <span class="feature-icon feature-gold"><svg viewBox="0 0 24 24"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg></span>
                            <span><strong>API-ready platform</strong><small>Connect tourism services through REST endpoints.</small></span>
                        </li>
                        <li>
                            <span class="feature-icon feature-green"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
                            <span><strong>Guest-focused workflows</strong><small>Keep reservations and hotel activity organized.</small></span>
                        </li>
                    </ul>
                </div>

                <div class="brand-footer"><span class="brand-footer-line"></span><span>SECURE HMS WORKSPACE</span></div>
            </aside>

            <section class="form-panel register-panel" aria-labelledby="register-heading">
                <div class="form-content">
                    <div class="form-emblem" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM20 8v6M23 11h-6"/></svg>
                    </div>
                    <div class="login-heading">
                        <span class="form-eyebrow">A WARMER WELCOME AWAITS</span>
                        <h2 id="register-heading">Create your account<span>.</span></h2>
                        <p>Share a few details to get started with HMS.</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-error" role="alert" aria-live="assertive">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                            <span><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    <?php endif; ?>

                    <form class="register-form" method="POST" action="" novalidate>
                        <div class="register-fields-grid">
                            <div class="form-field">
                                <label for="full_name">Full name <span class="required-mark" aria-hidden="true">*</span></label>
                                <div class="input-wrap">
                                    <span class="input-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
                                    <input type="text" id="full_name" name="full_name" required autocomplete="name" placeholder="Your full name" value="<?php echo htmlspecialchars($_POST['full_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" aria-label="Full name, required">
                                </div>
                            </div>
                            <div class="form-field">
                                <label for="username">Username <span class="required-mark" aria-hidden="true">*</span></label>
                                <div class="input-wrap">
                                    <span class="input-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
                                    <input type="text" id="username" name="username" required minlength="3" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Choose a username" value="<?php echo htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="username-hint">
                                </div>
                                <small class="field-hint" id="username-hint">At least 3 characters.</small>
                            </div>
                            <div class="form-field">
                                <label for="email">Email address <span class="required-mark" aria-hidden="true">*</span></label>
                                <div class="input-wrap">
                                    <span class="input-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg></span>
                                    <input type="email" id="email" name="email" required autocomplete="email" autocapitalize="none" placeholder="you@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                </div>
                            </div>
                            <div class="form-field">
                                <label for="phone">Phone number <span class="optional-mark">OPTIONAL</span></label>
                                <div class="input-wrap">
                                    <span class="input-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 3H5a2 2 0 0 0-2 2c0 8.8 7.2 16 16 16a2 2 0 0 0 2-2v-2l-5-2-2 3a14 14 0 0 1-8-8l3-2-2-5Z"/></svg></span>
                                    <input type="tel" id="phone" name="phone" autocomplete="tel" placeholder="+251…" value="<?php echo htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="phone-hint">
                                </div>
                                <small class="field-hint" id="phone-hint">Ethiopian number format.</small>
                            </div>
                            <div class="form-field">
                                <label for="password">Password <span class="required-mark" aria-hidden="true">*</span></label>
                                <div class="input-wrap password-wrap">
                                    <span class="input-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg></span>
                                    <input type="password" id="password" name="password" required minlength="6" autocomplete="new-password" placeholder="At least 6 characters" aria-describedby="password-hint">
                                    <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="password"><svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9M6.2 6.2C3.5 8.1 2 12 2 12s3.5 7 10 7a10.5 10.5 0 0 0 4.1-.8"/></svg></button>
                                </div>
                                <small class="field-hint" id="password-hint">Use at least 6 characters.</small>
                            </div>
                            <div class="form-field">
                                <label for="confirm_password">Confirm password <span class="required-mark" aria-hidden="true">*</span></label>
                                <div class="input-wrap password-wrap">
                                    <span class="input-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg></span>
                                    <input type="password" id="confirm_password" name="confirm_password" required minlength="6" autocomplete="new-password" placeholder="Enter your password again" aria-describedby="confirm-password-hint">
                                    <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="confirm_password"><svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9M6.2 6.2C3.5 8.1 2 12 2 12s3.5 7 10 7a10.5 10.5 0 0 0 4.1-.8"/></svg></button>
                                </div>
                                <small class="field-hint" id="confirm-password-hint">Enter the same password again.</small>
                            </div>
                        </div>

                        <button class="submit-button" type="submit">
                            <span class="submit-label">Create customer account</span>
                            <svg class="submit-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            <span class="submit-spinner" aria-hidden="true"></span>
                        </button>
                        <p class="account-note"><span aria-hidden="true">✦</span> New accounts are created with customer access.</p>
                    </form>

                    <div class="register-prompt"><span>Already have an account?</span> <a href="login.php">Sign in <span aria-hidden="true">↗</span></a></div>
                    <div class="form-divider"><span></span><i>OR</i><span></span></div>
                    <a class="back-home-link" href="../index.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg> Back to homepage</a>
                </div>
                <div class="form-panel-footer"><span>© <?php echo date('Y'); ?> HMS</span><span>YOUR HOSPITALITY, IN GOOD HANDS</span></div>
            </section>
        </div>
    </main>
</body>
</html>

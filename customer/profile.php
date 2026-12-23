<?php
/**
 * LUXESTAY Customer Profile Page
 * View and edit customer profile information.
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';

// Must be logged in as customer
requireLogin();
requireRole('customer');

$currentUser = getCurrentUser();
$db = new Database();
$conn = $db->getConnection();

// Load profile-only fields from the database. The shared session helper does
// not include phone or the password hash; the hash is used server-side only.
$stmt = $conn->prepare("SELECT full_name, email, phone, password FROM users WHERE user_id = ? LIMIT 1");
$stmt->execute([$currentUser['user_id']]);
$storedProfile = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
$currentUser = array_merge($currentUser, $storedProfile);

$errors = [];
$profileValues = [
    'full_name' => $currentUser['full_name'] ?? '',
    'email' => $currentUser['email'] ?? '',
    'phone' => $currentUser['phone'] ?? '',
];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $profileValues = [
        'full_name' => $fullName,
        'email' => $email,
        'phone' => $phone,
    ];

    // Validate basic info
    if (empty($fullName)) $errors[] = 'Full name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';

    // Check if email is already taken by another user
    if (!empty($email) && $email !== ($currentUser['email'] ?? '')) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $stmt->execute([$email, $currentUser['user_id']]);
        if ($stmt->fetch()) {
            $errors[] = 'Email is already taken.';
        }
    }

    // Validate password change if provided
    if (!empty($newPassword)) {
        if (empty($currentPassword)) {
            $errors[] = 'Current password is required to change password.';
        } elseif (empty($currentUser['password']) || !password_verify($currentPassword, $currentUser['password'])) {
            $errors[] = 'Current password is incorrect.';
        }

        if (strlen($newPassword) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        }

        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New passwords do not match.';
        }
    }

    if (empty($errors)) {
        try {
            if (!empty($newPassword)) {
                // Update with new password
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, password = ? WHERE user_id = ?");
                $stmt->execute([$fullName, $email, $phone, $hashedPassword, $currentUser['user_id']]);
            } else {
                // Update without password change
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?");
                $stmt->execute([$fullName, $email, $phone, $currentUser['user_id']]);
            }

            // Keep the session profile in sync with the database.
            $_SESSION['full_name'] = $fullName;
            $_SESSION['email'] = $email;
            $_SESSION['phone'] = $phone;
            $_SESSION['user'] = array_merge($_SESSION['user'] ?? [], [
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
            ]);

            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Profile updated successfully!'];
            header('Location: profile.php');
            exit;

        } catch (Exception $e) {
            error_log('Customer profile update failed: ' . $e->getMessage());
            $errors[] = 'Failed to update profile. Please try again.';
        }
    }

    if (!empty($errors)) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => implode("\n", $errors)];
    }
}

// Get booking statistics
$stmt = $conn->prepare("SELECT
                        COUNT(*) as total_bookings,
                        COALESCE(SUM(total_price), 0) as total_spent,
                        MIN(booking_date) as member_since
                        FROM bookings
                        WHERE customer_id = ?");
$stmt->execute([$currentUser['user_id']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

// Consume customer flash messages and shared flash helper messages.
if (isset($_SESSION['flash']) && is_array($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
} else {
    $flash = getFlashMessage();
}
$flashClass = (($flash['type'] ?? '') === 'success') ? 'success' : 'error';
$profileInitial = strtoupper(substr($currentUser['full_name'] ?: 'G', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#080F1B">
    <meta name="description" content="Manage your HMS profile and account preferences.">
    <title>My Profile — HMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/design-system/reset.css">
    <link rel="stylesheet" href="../assets/css/customer-account.css">
    <script src="../assets/js/customer-account.js" defer></script>
    <script src="../assets/js/theme-toggle.js" defer></script>
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="account-header">
        <nav class="account-nav page-width" aria-label="Main navigation">
            <a class="brand" href="index.php" aria-label="HMS home">
                <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M5 25V12.5L16 5l11 7.5V25H5Z"/><path d="M11 25v-7h10v7M11 13h.01M16 13h.01M21 13h.01"/></svg></span>
                <span class="brand-copy"><strong>HMS</strong><small>HOTEL MANAGEMENT</small></span>
            </a>
            <button class="account-nav-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="customer-account-nav"><span></span><span></span><span></span></button>
            <div class="account-nav-menu" id="customer-account-nav">
                <a class="account-nav-link" href="index.php">Discover stays</a>
                <a class="account-nav-link" href="bookings.php">My bookings</a>
                <a class="account-nav-link is-active" href="profile.php" aria-current="page">Profile</a>
                <a class="account-nav-link" href="../api/index.php" target="_blank" rel="noopener">API Documentation</a>
                <a class="account-nav-link" href="../index.php#integration">REST API</a>
                <a class="account-nav-link" href="../testing/api-tester.html" target="_blank" rel="noopener">API Testing</a>
                <a class="account-nav-logout" href="../auth/logout.php">Log out <span aria-hidden="true">↗</span></a>
            </div>
        </nav>
    </header>

    <main id="main-content" class="account-main">
        <section class="account-hero profile-hero" aria-labelledby="page-title">
            <div class="account-hero-glow" aria-hidden="true"></div>
            <div class="page-width profile-hero-inner">
                <div class="profile-identity"><span class="profile-avatar" aria-hidden="true"><?php echo htmlspecialchars($profileInitial, ENT_QUOTES, 'UTF-8'); ?></span><div><span class="account-eyebrow"><i></i> YOUR LUXESTAY ACCOUNT</span><h1 id="page-title">Your profile<span>.</span></h1><p><?php echo htmlspecialchars($currentUser['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p></div></div>
                <a class="profile-hero-link" href="bookings.php"><span class="profile-link-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><span><strong>View my bookings</strong><small>See your upcoming stays</small></span><b aria-hidden="true">↗</b></a>
            </div>
        </section>

        <section class="page-width profile-layout" aria-label="Profile settings and account overview">
            <div class="profile-main-column">
                <?php if ($flash && !empty($flash['message'])): ?>
                    <div class="account-alert account-alert-<?php echo $flashClass; ?>" role="<?php echo $flashClass === 'error' ? 'alert' : 'status'; ?>" aria-live="polite">
                        <span class="alert-icon" aria-hidden="true"><?php echo $flashClass === 'success' ? '✓' : '!'; ?></span>
                        <span><?php echo nl2br(htmlspecialchars((string) $flash['message'], ENT_QUOTES, 'UTF-8')); ?></span>
                    </div>
                <?php endif; ?>

                <section class="profile-card" aria-labelledby="profile-settings-heading">
                    <div class="profile-card-heading"><span class="section-kicker">ACCOUNT DETAILS</span><h2 id="profile-settings-heading">Profile settings</h2><p>Keep your contact details current for a smoother stay.</p></div>
                    <form method="POST" action="" class="profile-form" autocomplete="on">
                        <div class="profile-form-section">
                            <div class="form-section-heading"><span class="form-section-icon form-icon-blue"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span><div><h3>Personal information</h3><p>Your name and the best way to reach you.</p></div></div>
                            <div class="profile-fields-grid">
                                <div class="account-field"><label for="full_name">Full name</label><input id="full_name" type="text" name="full_name" class="account-input" autocomplete="name" value="<?php echo htmlspecialchars($profileValues['full_name'], ENT_QUOTES, 'UTF-8'); ?>" required></div>
                                <div class="account-field"><label for="email">Email address</label><input id="email" type="email" name="email" class="account-input" autocomplete="email" value="<?php echo htmlspecialchars($profileValues['email'], ENT_QUOTES, 'UTF-8'); ?>" required></div>
                                <div class="account-field account-field-wide"><label for="phone">Phone number <span>OPTIONAL</span></label><input id="phone" type="tel" name="phone" class="account-input" autocomplete="tel" value="<?php echo htmlspecialchars($profileValues['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Add a contact number"></div>
                            </div>
                        </div>

                        <div class="profile-form-section password-section">
                            <div class="form-section-heading"><span class="form-section-icon form-icon-gold"><svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg></span><div><h3>Change password</h3><p>Leave these fields blank if you want to keep your current password.</p></div></div>
                            <div class="profile-fields-grid">
                                <div class="account-field account-field-wide"><label for="current_password">Current password</label><div class="account-password-wrap"><input id="current_password" type="password" name="current_password" class="account-input" autocomplete="current-password" placeholder="Enter current password"><button class="account-password-toggle" type="button" aria-label="Show current password" aria-pressed="false" aria-controls="current_password"><svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9M6.2 6.2C3.5 8.1 2 12 2 12s3.5 7 10 7a10.5 10.5 0 0 0 4.1-.8"/></svg></button></div><small>Required only when setting a new password.</small></div>
                                <div class="account-field"><label for="new_password">New password</label><div class="account-password-wrap"><input id="new_password" type="password" name="new_password" class="account-input" autocomplete="new-password" minlength="6" placeholder="At least 6 characters"><button class="account-password-toggle" type="button" aria-label="Show new password" aria-pressed="false" aria-controls="new_password"><svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9M6.2 6.2C3.5 8.1 2 12 2 12s3.5 7 10 7a10.5 10.5 0 0 0 4.1-.8"/></svg></button></div><small>Use at least 6 characters.</small></div>
                                <div class="account-field"><label for="confirm_password">Confirm new password</label><div class="account-password-wrap"><input id="confirm_password" type="password" name="confirm_password" class="account-input" autocomplete="new-password" placeholder="Re-enter new password"><button class="account-password-toggle" type="button" aria-label="Show password confirmation" aria-pressed="false" aria-controls="confirm_password"><svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9M6.2 6.2C3.5 8.1 2 12 2 12s3.5 7 10 7a10.5 10.5 0 0 0 4.1-.8"/></svg></button></div></div>
                            </div>
                        </div>

                        <div class="profile-form-actions"><button type="reset" class="account-button account-button-quiet">Reset changes</button><button type="submit" class="account-button account-button-primary">Save changes <span aria-hidden="true">→</span></button></div>
                    </form>
                </section>
            </div>

            <aside class="profile-sidebar" aria-label="Account summary">
                <section class="profile-summary-card">
                    <div class="summary-card-heading"><span class="section-kicker">YOUR ACCOUNT</span><h2>At a glance</h2></div>
                    <div class="summary-stat"><span class="summary-stat-icon summary-blue"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><div><strong><?php echo number_format((int) ($stats['total_bookings'] ?? 0)); ?></strong><span>Total bookings</span></div></div>
                    <div class="summary-stat"><span class="summary-stat-icon summary-gold"><svg viewBox="0 0 24 24"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span><div><strong><?php echo htmlspecialchars(formatCurrency((float) ($stats['total_spent'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></strong><span>Booking value</span></div></div>
                    <div class="summary-stat"><span class="summary-stat-icon summary-green"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><div><strong><?php echo !empty($stats['member_since']) ? htmlspecialchars(date('M Y', strtotime($stats['member_since'])), ENT_QUOTES, 'UTF-8') : '—'; ?></strong><span>First booking</span></div></div>
                </section>
                <section class="profile-quick-card">
                    <span class="section-kicker">KEEP EXPLORING</span><h2>Quick links</h2>
                    <a href="bookings.php" class="profile-quick-link"><span class="quick-link-icon quick-blue"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><span>My bookings</span><b aria-hidden="true">↗</b></a>
                    <a href="index.php#search" class="profile-quick-link"><span class="quick-link-icon quick-gold"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4M11 8v6M8 11h6"/></svg></span><span>Search hotels</span><b aria-hidden="true">↗</b></a>
                    <a href="../auth/logout.php" class="profile-quick-link"><span class="quick-link-icon quick-muted"><svg viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3M21 19V5a2 2 0 0 0-2-2h-5"/></svg></span><span>Log out</span><b aria-hidden="true">↗</b></a>
                </section>
                <div class="profile-security-note"><span aria-hidden="true">✦</span><p>Your account details are used to keep your reservations and stay information together.</p></div>
            </aside>
        </section>
    </main>

    <footer class="account-footer"><div class="page-width"><a href="index.php">HMS</a><span>Thoughtful stays, beautifully found.</span><a href="#top">Back to top ↑</a></div></footer>
</body>
</html>

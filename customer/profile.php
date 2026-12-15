<?php
/**
 * LUXESTAY Customer Profile Page
 * View and edit customer profile information
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';

// Must be logged in as customer
requireLogin();
requireRole('customer');

$currentUser = getCurrentUser();

$db = new Database();
$conn = $db->getConnection();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $errors = [];

    // Validate basic info
    if (empty($fullName)) $errors[] = 'Full name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';

    // Check if email is already taken by another user
    if ($email !== $currentUser['email']) {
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
        } elseif (!password_verify($currentPassword, $currentUser['password'])) {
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

            // Update session
            $_SESSION['user']['full_name'] = $fullName;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['phone'] = $phone;

            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Profile updated successfully!'];
            header('Location: profile.php');
            exit;

        } catch (Exception $e) {
            $errors[] = 'Failed to update profile. Please try again.';
        }
    }

    if (!empty($errors)) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => implode('<br>', $errors)];
    }
}

// Get booking statistics
$stmt = $conn->prepare("SELECT 
                        COUNT(*) as total_bookings,
                        SUM(total_price) as total_spent,
                        MIN(booking_date) as member_since
                        FROM bookings 
                        WHERE customer_id = ?");
$stmt->execute([$currentUser['user_id']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get flash message
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - HMS</title>
    
    <!-- Design System CSS -->
    <link rel="stylesheet" href="../assets/css/design-system/reset.css">
    <link rel="stylesheet" href="../assets/css/design-system/tokens.css">
    <link rel="stylesheet" href="../assets/css/design-system/utilities.css">
    
    <!-- Component CSS -->
    <link rel="stylesheet" href="../assets/css/components/buttons.css">
    <link rel="stylesheet" href="../assets/css/components/cards.css">
    <link rel="stylesheet" href="../assets/css/components/forms.css">
    <link rel="stylesheet" href="../assets/css/components/badges.css">
    <link rel="stylesheet" href="../assets/css/components/alerts.css">
    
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
            max-width: 1200px;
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

        /* Header Section */
        .header-section {
            background: linear-gradient(135deg, var(--primary-navy) 0%, #1a3a5a 100%);
            color: white;
            padding: 3rem 2rem;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            background: var(--gold-accent);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: 700;
            color: white;
        }

        .header-info h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .header-info p {
            font-size: 1.125rem;
            opacity: 0.9;
        }

        /* Main Container */
        .main-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem 2rem;
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 2rem;
            align-items: start;
        }

        /* Profile Form */
        .profile-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        }

        .card-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-color);
        }

        .form-section {
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-input {
            width: 100%;
            padding: 0.875rem;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--gold-accent);
            box-shadow: 0 0 0 3px rgba(201, 164, 92, 0.1);
        }

        .form-hint {
            font-size: 0.875rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn {
            padding: 0.875rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            font-size: 1rem;
            transition: transform 0.2s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--gold-accent) 0%, #b8935a 100%);
            color: white;
        }

        .btn-secondary {
            background: white;
            color: var(--text-primary);
            border: 2px solid var(--border-color);
        }

        /* Stats Card */
        .stats-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }

        .stat-item {
            padding: 1rem;
            background: var(--bg-secondary);
            border-radius: 8px;
            margin-bottom: 1rem;
            text-align: center;
        }

        .stat-item:last-child {
            margin-bottom: 0;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--gold-accent);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            font-size: 0.95rem;
            color: var(--text-secondary);
            font-weight: 500;
        }

        /* Quick Links */
        .quick-links {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        }

        .quick-link {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            border-radius: 8px;
            text-decoration: none;
            color: var(--text-primary);
            transition: background 0.2s;
            margin-bottom: 0.75rem;
        }

        .quick-link:hover {
            background: var(--bg-secondary);
        }

        .link-icon {
            font-size: 1.5rem;
        }

        .link-text {
            font-weight: 500;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .main-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }

            .navbar-menu {
                display: none;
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
                <a href="index.php" class="navbar-link">Home</a>
                <a href="bookings.php" class="navbar-link">My Bookings</a>
                <a href="profile.php" class="navbar-link" style="color: var(--gold-accent);">Profile</a>
                <a href="../auth/logout.php" class="navbar-link">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Header Section -->
    <div class="header-section">
        <div class="header-content">
            <div class="profile-avatar">
                <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
            </div>
            <div class="header-info">
                <h1><?php echo htmlspecialchars($currentUser['full_name']); ?></h1>
                <p><?php echo htmlspecialchars($currentUser['email']); ?></p>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="main-container">

        <!-- Profile Form -->
        <div class="profile-card">
            <h2 class="card-title">Profile Settings</h2>

            <!-- Flash Message -->
            <?php if ($flash && isset($flash['message']) && $flash['message']): ?>
                <div class="alert alert-<?php echo $flash['type']; ?>" style="margin-bottom: 2rem; border-radius: 12px;">
                    <?php echo $flash['message']; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <!-- Personal Information -->
                <div class="form-section">
                    <h3 class="section-title">Personal Information</h3>
                    
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-input" 
                               value="<?php echo htmlspecialchars($currentUser['full_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-input" 
                               value="<?php echo htmlspecialchars($currentUser['email']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone" class="form-input" 
                               value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>" 
                               placeholder="+1 (555) 000-0000">
                    </div>
                </div>

                <!-- Change Password -->
                <div class="form-section">
                    <h3 class="section-title">Change Password</h3>
                    <p class="form-hint" style="margin-bottom: 1rem;">Leave blank if you don't want to change your password</p>

                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-input" 
                               placeholder="Enter current password">
                    </div>

                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-input" 
                               placeholder="Enter new password (min. 6 characters)">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-input" 
                               placeholder="Confirm new password">
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <button type="reset" class="btn btn-secondary">Reset</button>
                </div>

            </form>
        </div>

        <!-- Sidebar -->
        <aside>

            <!-- Stats Card -->
            <div class="stats-card">
                <h3 class="card-title">Account Statistics</h3>
                
                <div class="stat-item">
                    <div class="stat-value"><?php echo $stats['total_bookings'] ?? 0; ?></div>
                    <div class="stat-label">Total Bookings</div>
                </div>

                <div class="stat-item">
                    <div class="stat-value"><?php echo formatCurrency($stats['total_spent'] ?? 0); ?></div>
                    <div class="stat-label">Total Spent</div>
                </div>

                <div class="stat-item">
                    <div class="stat-value">
                        <?php echo $stats['member_since'] ? date('M Y', strtotime($stats['member_since'])) : date('M Y'); ?>
                    </div>
                    <div class="stat-label">Member Since</div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="quick-links">
                <h3 class="card-title">Quick Links</h3>
                
                <a href="bookings.php" class="quick-link">
                    <span class="link-icon">📅</span>
                    <span class="link-text">My Bookings</span>
                </a>

                <a href="index.php" class="quick-link">
                    <span class="link-icon">🔍</span>
                    <span class="link-text">Search Hotels</span>
                </a>

                <a href="../auth/logout.php" class="quick-link">
                    <span class="link-icon">🚪</span>
                    <span class="link-text">Logout</span>
                </a>
            </div>

        </aside>

    </div>

</body>
</html>

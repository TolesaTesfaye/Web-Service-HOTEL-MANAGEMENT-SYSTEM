<?php
require_once '../includes/functions.php';
require_once '../classes/User.php';
requireRole('admin');

$currentUser = getCurrentUser();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $full_name = sanitizeInput($_POST['full_name'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'customer';
    $status = $_POST['status'] ?? 'active';
    
    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
        $error = 'Please fill in all required fields.';
    } elseif (!isValidEmail($email)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($username) < 3) {
        $error = 'Username must be at least 3 characters long.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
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
                $error = 'Email already registered. Please use another.';
            } 
            // Create the user
            else {
                $userData = [
                    'username' => $username,
                    'email' => $email,
                    'password' => $password,
                    'full_name' => $full_name,
                    'phone' => $phone,
                    'role' => $role,
                    'status' => $status
                ];
                
                $userId = $user->create($userData);
                
                if ($userId) {
                    logActivity($currentUser['user_id'], 'CREATE_USER', "Created user: $username (ID: $userId)");
                    setFlashMessage('success', 'User created successfully!');
                    header('Location: users.php');
                    exit();
                } else {
                    $error = 'User creation failed. Please try again.';
                }
            }
        } catch (Exception $e) {
            $error = 'User creation failed. Please try again later.';
            error_log("User creation error: " . $e->getMessage());
        }
    }
}

$pageTitle = 'Create User';
$pageDescription = 'Add a new HMS platform user';
$additionalCSS = ['../assets/css/admin-dashboard.css'];

include_once '../components/layout/admin-header.php';
include_once '../components/layout/admin-sidebar.php';
include_once '../components/layout/admin-topbar.php';
?>

<main class="main-content admin-dashboard admin-users" id="main-content">
    <div class="page-header">
        <div class="page-header-left">
            <h1 class="page-title">Create User</h1>
            <p class="page-subtitle">Add a new account to the HMS platform</p>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error" style="margin-bottom: var(--space-6);">
            <div class="alert-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <div class="alert-message"><?php echo htmlspecialchars($error); ?></div>
        </div>
    <?php endif; ?>

    <section class="content-card" style="max-width: 760px;">
        <form method="POST" action="">
            <div class="form-group">
                <label class="form-label required" for="full_name">Full Name</label>
                <input class="form-input" type="text" id="full_name" name="full_name" required
                       value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
            </div>

            <div class="form-group">
                <label class="form-label required" for="username">Username</label>
                <input class="form-input" type="text" id="username" name="username" required
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                <span class="form-help">At least 3 characters</span>
            </div>

            <div class="form-group">
                <label class="form-label required" for="email">Email</label>
                <input class="form-input" type="email" id="email" name="email" required
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="phone">Phone Number</label>
                <input class="form-input" type="tel" id="phone" name="phone"
                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                <span class="form-help">Ethiopian format: +251XXXXXXXXX or 09XXXXXXXX</span>
            </div>

            <div class="form-group">
                <label class="form-label required" for="password">Password</label>
                <input class="form-input" type="password" id="password" name="password" required>
                <span class="form-help">At least 6 characters</span>
            </div>

            <div class="form-group">
                <label class="form-label required" for="role">Role</label>
                <select class="form-select" id="role" name="role" required>
                    <option value="customer" <?php echo (isset($_POST['role']) && $_POST['role'] === 'customer') ? 'selected' : ''; ?>>Customer</option>
                    <option value="manager" <?php echo (isset($_POST['role']) && $_POST['role'] === 'manager') ? 'selected' : ''; ?>>Manager</option>
                    <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label required" for="status">Status</label>
                <select class="form-select" id="status" name="status" required>
                    <option value="active" <?php echo (!isset($_POST['status']) || $_POST['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo (isset($_POST['status']) && $_POST['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>

            <div class="flex-row" style="margin-top: var(--space-6);">
                <button type="submit" class="btn btn-primary">Create User</button>
                <a href="users.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </section>
</main>

<?php include_once '../components/layout/admin-footer.php'; ?>

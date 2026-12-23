<?php
require_once '../includes/functions.php';
require_once '../classes/User.php';
requireRole('admin');

$currentUser = getCurrentUser();
$userObj = new User();
$error = '';
$success = '';

// Get user ID
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($userId <= 0) {
    setFlashMessage('error', 'Invalid user ID');
    header('Location: users.php');
    exit();
}

// Get user data
$userData = $userObj->getUserById($userId);

if (!$userData) {
    setFlashMessage('error', 'User not found');
    header('Location: users.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    $full_name = sanitizeInput($_POST['full_name'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'customer';
    $status = $_POST['status'] ?? 'active';
    
    // Validation
    if (empty($email) || empty($full_name)) {
        $error = 'Please fill in all required fields.';
    } elseif (!isValidEmail($email)) {
        $error = 'Please enter a valid email address.';
    } elseif (!empty($phone) && !isValidPhone($phone)) {
        $error = 'Please enter a valid Ethiopian phone number.';
    } else {
        try {
            // Check if email is taken by another user
            if ($email !== $userData['email'] && $userObj->emailExists($email)) {
                $error = 'Email already registered to another user.';
            } else {
                // Update user
                $userObj->user_id = $userId;
                $userObj->full_name = $full_name;
                $userObj->email = $email;
                $userObj->phone = $phone;
                
                if ($userObj->update()) {
                    // Update role and status separately
                    $db = new Database();
                    $conn = $db->getConnection();
                    $stmt = $conn->prepare("UPDATE users SET role = ?, status = ? WHERE user_id = ?");
                    $stmt->execute([$role, $status, $userId]);
                    
                    logActivity($currentUser['user_id'], 'UPDATE_USER', "Updated user: {$userData['username']} (ID: $userId)");
                    setFlashMessage('success', 'User updated successfully!');
                    header('Location: users.php');
                    exit();
                } else {
                    $error = 'User update failed. Please try again.';
                }
            }
        } catch (Exception $e) {
            $error = 'User update failed. Please try again later.';
            error_log("User update error: " . $e->getMessage());
        }
    }
}

$pageTitle = 'Edit User';
$pageDescription = 'Update HMS platform user details';
$additionalCSS = ['../assets/css/admin-dashboard.css'];

include_once '../components/layout/admin-header.php';
include_once '../components/layout/admin-sidebar.php';
include_once '../components/layout/admin-topbar.php';
?>

<main class="main-content admin-dashboard admin-users" id="main-content">
    <div class="page-header">
        <div class="page-header-left">
            <h1 class="page-title">Edit User</h1>
            <p class="page-subtitle">Update details for <?php echo htmlspecialchars($userData['username']); ?></p>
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
                <label class="form-label" for="username">Username</label>
                <input class="form-input" type="text" id="username" value="<?php echo htmlspecialchars($userData['username']); ?>" disabled>
                <span class="form-help">Username cannot be changed</span>
            </div>

            <div class="form-group">
                <label class="form-label required" for="full_name">Full Name</label>
                <input class="form-input" type="text" id="full_name" name="full_name" required
                       value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : htmlspecialchars($userData['full_name']); ?>">
            </div>

            <div class="form-group">
                <label class="form-label required" for="email">Email</label>
                <input class="form-input" type="email" id="email" name="email" required
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : htmlspecialchars($userData['email']); ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="phone">Phone Number</label>
                <input class="form-input" type="tel" id="phone" name="phone"
                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : htmlspecialchars($userData['phone'] ?? ''); ?>">
                <span class="form-help">Ethiopian format: +251XXXXXXXXX or 09XXXXXXXX</span>
            </div>

            <div class="form-group">
                <label class="form-label required" for="role">Role</label>
                <select class="form-select" id="role" name="role" required>
                    <?php
                    $selectedRole = isset($_POST['role']) ? $_POST['role'] : $userData['role'];
                    ?>
                    <option value="customer" <?php echo $selectedRole === 'customer' ? 'selected' : ''; ?>>Customer</option>
                    <option value="manager" <?php echo $selectedRole === 'manager' ? 'selected' : ''; ?>>Manager</option>
                    <option value="admin" <?php echo $selectedRole === 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label required" for="status">Status</label>
                <select class="form-select" id="status" name="status" required>
                    <?php
                    $selectedStatus = isset($_POST['status']) ? $_POST['status'] : $userData['status'];
                    ?>
                    <option value="active" <?php echo $selectedStatus === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $selectedStatus === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>

            <div class="flex-row" style="margin-top: var(--space-6);">
                <button type="submit" class="btn btn-primary">Update User</button>
                <a href="users.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </section>
</main>

<?php include_once '../components/layout/admin-footer.php'; ?>

<?php
/**
 * LUXESTAY User Management
 * Administration view for platform accounts.
 */

require_once '../includes/functions.php';
require_once '../classes/User.php';
requireRole('admin');

$user = new User();
$currentUser = getCurrentUser();

$pageTitle = 'Users';
$pageDescription = 'Manage HMS platform users';
$additionalCSS = [
    '../assets/css/admin-dashboard.css',
    '../assets/css/admin-users.css',
];
$additionalJS = ['../assets/js/admin-users.js'];

// Read one-time feedback from existing user create/edit/delete actions.
$message = '';
$messageType = '';
$flash = getFlashMessage();
if ($flash) {
    $message = (string) ($flash['message'] ?? '');
    $messageType = ($flash['type'] ?? '') === 'success' ? 'success' : 'error';
}

$allUsers = $user->getAllUsers();
$roleCounts = ['admin' => 0, 'manager' => 0, 'customer' => 0];
$statusCounts = ['active' => 0, 'inactive' => 0];
foreach ($allUsers as $record) {
    $roleKey = strtolower($record['role'] ?? '');
    $statusKey = strtolower($record['status'] ?? '');
    if (isset($roleCounts[$roleKey])) $roleCounts[$roleKey]++;
    if (isset($statusCounts[$statusKey])) $statusCounts[$statusKey]++;
}

// Use the shared admin shell (which also loads the page-specific styles).
include_once '../components/layout/admin-header.php';
include_once '../components/layout/admin-sidebar.php';
include_once '../components/layout/admin-topbar.php';
?>

<main class="main-content admin-dashboard admin-users" id="main-content">
    <section class="users-page-heading" aria-labelledby="users-title">
        <div>
            <span class="dashboard-eyebrow"><i></i> ADMINISTRATION / ACCESS CONTROL</span>
            <h1 id="users-title">User management<span>.</span></h1>
            <p>Manage account access and roles across your HMS platform.</p>
        </div>
        <a href="user-create.php" class="users-create-button"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Create new user <span aria-hidden="true">↗</span></a>
    </section>

    <?php if ($message !== ''): ?>
        <div class="users-alert users-alert-<?php echo htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?>" role="<?php echo $messageType === 'error' ? 'alert' : 'status'; ?>" aria-live="polite">
            <span class="users-alert-icon" aria-hidden="true"><?php echo $messageType === 'success' ? '✓' : '!'; ?></span>
            <span><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    <?php endif; ?>

    <section class="users-stat-grid" aria-label="User account totals">
        <article class="kpi-card kpi-blue"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M22 11h-6"/></svg></span><span class="kpi-tag">ACCOUNTS</span></div><div class="kpi-value"><?php echo number_format(count($allUsers)); ?></div><div class="kpi-label">Total accounts</div><div class="kpi-foot"><span class="kpi-dot"></span>All registered users</div></article>
        <article class="kpi-card kpi-violet"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M12 3 20 7v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4Z"/><path d="m9 12 2 2 4-4"/></svg></span><span class="kpi-tag">ADMINS</span></div><div class="kpi-value"><?php echo number_format($roleCounts['admin']); ?></div><div class="kpi-label">Administrators</div><div class="kpi-foot"><span class="kpi-dot"></span>Platform-wide access</div></article>
        <article class="kpi-card kpi-gold"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7"/></svg></span><span class="kpi-tag">MANAGERS</span></div><div class="kpi-value"><?php echo number_format($roleCounts['manager']); ?></div><div class="kpi-label">Managers</div><div class="kpi-foot"><span class="kpi-dot"></span>Hotel operations access</div></article>
        <article class="kpi-card kpi-green"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span><span class="kpi-tag">CUSTOMERS</span></div><div class="kpi-value"><?php echo number_format($roleCounts['customer']); ?></div><div class="kpi-label">Customers</div><div class="kpi-foot"><span class="kpi-dot"></span><?php echo number_format($statusCounts['active']); ?> active accounts</div></article>
    </section>

    <section class="users-directory-panel" aria-labelledby="directory-title">
        <div class="directory-heading">
            <div><span class="panel-kicker">ACCOUNT DIRECTORY</span><h2 id="directory-title">All users</h2><p>Review profiles, account status and access roles.</p></div>
            <span class="directory-total"><strong><?php echo number_format(count($allUsers)); ?></strong> total</span>
        </div>

        <div class="users-toolbar" role="search" aria-label="Filter users">
            <label class="users-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg><span class="visually-hidden">Search users</span><input type="search" id="user-search" placeholder="Search name, username or email" autocomplete="off"></label>
            <label class="visually-hidden" for="role-filter">Filter by role</label>
            <select id="role-filter" class="users-filter"><option value="">All roles</option><option value="admin">Admin</option><option value="manager">Manager</option><option value="customer">Customer</option></select>
            <label class="visually-hidden" for="status-filter">Filter by account status</label>
            <select id="status-filter" class="users-filter"><option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option></select>
            <button type="button" class="users-clear" id="clear-user-filters">Clear filters</button>
        </div>

        <div class="users-table-wrap">
            <table class="users-table">
                <thead><tr><th scope="col">User</th><th scope="col">Contact</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Registered</th><th scope="col" class="users-actions-heading">Actions</th></tr></thead>
                <tbody id="users-table-body">
                    <?php foreach ($allUsers as $userData): ?>
                        <?php
                        $recordId = (int) $userData['user_id'];
                        $recordRole = strtolower($userData['role'] ?? '');
                        $recordStatus = strtolower($userData['status'] ?? '');
                        $roleClass = in_array($recordRole, ['admin', 'manager', 'customer'], true) ? $recordRole : 'other';
                        $statusClass = in_array($recordStatus, ['active', 'inactive'], true) ? $recordStatus : 'other';
                        $recordName = (string) ($userData['full_name'] ?? '');
                        $recordUsername = (string) ($userData['username'] ?? '');
                        $recordEmail = (string) ($userData['email'] ?? '');
                        $recordPhone = (string) ($userData['phone'] ?? '');
                        $userInitial = strtoupper(substr($recordName !== '' ? $recordName : $recordUsername, 0, 1));
                        $searchText = strtolower(implode(' ', [$recordName, $recordUsername, $recordEmail, $recordPhone]));
                        $isCurrentUser = $recordId === (int) ($currentUser['user_id'] ?? 0);
                        ?>
                        <tr class="user-row" data-search-text="<?php echo htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8'); ?>" data-user-role="<?php echo htmlspecialchars($recordRole, ENT_QUOTES, 'UTF-8'); ?>" data-user-status="<?php echo htmlspecialchars($recordStatus, ENT_QUOTES, 'UTF-8'); ?>">
                            <td><div class="user-cell"><span class="user-avatar avatar-<?php echo htmlspecialchars($roleClass, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"><?php echo htmlspecialchars($userInitial, ENT_QUOTES, 'UTF-8'); ?></span><span class="user-identity"><strong><?php echo htmlspecialchars($recordName !== '' ? $recordName : $recordUsername, ENT_QUOTES, 'UTF-8'); ?><?php if ($isCurrentUser): ?><em>You</em><?php endif; ?></strong><small>@<?php echo htmlspecialchars($recordUsername, ENT_QUOTES, 'UTF-8'); ?></small></span></div></td>
                            <td><div class="user-contact"><a href="mailto:<?php echo htmlspecialchars($recordEmail, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($recordEmail, ENT_QUOTES, 'UTF-8'); ?></a><small><?php echo htmlspecialchars($recordPhone !== '' ? $recordPhone : 'No phone listed', ENT_QUOTES, 'UTF-8'); ?></small></div></td>
                            <td><span class="role-badge role-<?php echo htmlspecialchars($roleClass, ENT_QUOTES, 'UTF-8'); ?>"><i></i><?php echo htmlspecialchars(ucfirst($recordRole !== '' ? $recordRole : 'Other'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td><span class="account-status status-<?php echo htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8'); ?>"><i></i><?php echo htmlspecialchars(ucfirst($recordStatus !== '' ? $recordStatus : 'Unknown'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="registered-date"><?php echo !empty($userData['created_at']) ? htmlspecialchars(formatDate($userData['created_at'], 'M d, Y'), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                            <td><div class="user-row-actions"><a class="row-action row-action-edit" href="user-edit.php?id=<?php echo $recordId; ?>" aria-label="Edit <?php echo htmlspecialchars($recordName !== '' ? $recordName : $recordUsername, ENT_QUOTES, 'UTF-8'); ?>">Edit</a><?php if (!$isCurrentUser): ?><a class="row-action row-action-delete" href="user-delete.php?id=<?php echo $recordId; ?>" data-confirm-delete="<?php echo htmlspecialchars($recordName !== '' ? $recordName : $recordUsername, ENT_QUOTES, 'UTF-8'); ?>" aria-label="Delete <?php echo htmlspecialchars($recordName !== '' ? $recordName : $recordUsername, ENT_QUOTES, 'UTF-8'); ?>">Delete</a><?php endif; ?></div></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="users-no-results" id="users-no-results" hidden><span>⌕</span><strong>No users match these filters</strong><p>Try a different search, role or status.</p></div>
            <?php if (count($allUsers) === 0): ?>
                <div class="users-empty-state"><span class="empty-users-icon"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M22 11h-6"/></svg></span><strong>No user accounts yet</strong><p>Create a user to begin managing platform access.</p><a href="user-create.php" class="users-create-button">Create first user <span aria-hidden="true">→</span></a></div>
            <?php endif; ?>
        </div>
        <div class="users-table-footer"><span id="users-visible-count" aria-live="polite">Showing <?php echo number_format(count($allUsers)); ?> users</span><span>Accounts are sorted by most recently registered.</span></div>
    </section>
</main>

<?php include_once '../components/layout/admin-footer.php'; ?>

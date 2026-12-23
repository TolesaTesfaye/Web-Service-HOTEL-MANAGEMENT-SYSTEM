<?php
/**
 * LUXESTAY Activity Logs
 * Administrative audit trail for user and system activity.
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('admin');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

$pageTitle = 'Activity Logs';
$pageDescription = 'Review the HMS administrative audit trail';
$additionalCSS = [
    '../assets/css/admin-dashboard.css',
    '../assets/css/admin-activity-logs.css',
];

$perPage = 50;
$page = max(1, (int) ($_GET['page'] ?? 1));
$searchTerm = trim((string) ($_GET['q'] ?? ''));
$allowedActionFilters = ['login', 'logout', 'create', 'update', 'delete', 'other'];
$actionFilter = $_GET['action'] ?? '';
if (!in_array($actionFilter, $allowedActionFilters, true)) {
    $actionFilter = '';
}

$whereConditions = [];
$queryParams = [];
if ($searchTerm !== '') {
    $whereConditions[] = "(COALESCE(u.full_name, '') LIKE ?
                           OR COALESCE(u.username, '') LIKE ?
                           OR a.action LIKE ?
                           OR a.description LIKE ?
                           OR COALESCE(a.ip_address, '') LIKE ?)";
    $term = '%' . $searchTerm . '%';
    array_push($queryParams, $term, $term, $term, $term, $term);
}

$actionWhere = [
    'login' => "UPPER(a.action) LIKE 'LOGIN%'",
    'logout' => "UPPER(a.action) LIKE 'LOGOUT%'",
    'create' => "UPPER(a.action) LIKE 'CREATE%'",
    'update' => "UPPER(a.action) LIKE 'UPDATE%'",
    'delete' => "UPPER(a.action) LIKE 'DELETE%'",
    'other' => "UPPER(a.action) NOT LIKE 'LOGIN%' AND UPPER(a.action) NOT LIKE 'LOGOUT%' AND UPPER(a.action) NOT LIKE 'CREATE%' AND UPPER(a.action) NOT LIKE 'UPDATE%' AND UPPER(a.action) NOT LIKE 'DELETE%'",
];
if ($actionFilter !== '') {
    $whereConditions[] = $actionWhere[$actionFilter];
}
$whereSql = $whereConditions ? ' WHERE ' . implode(' AND ', $whereConditions) : '';
$fromSql = " FROM activity_logs a LEFT JOIN users u ON a.user_id = u.user_id";

// Apply the same filters to the result count and current page.
$stmt = $conn->prepare("SELECT COUNT(*) as count" . $fromSql . $whereSql);
$stmt->execute($queryParams);
$totalLogs = (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];
$totalPages = max(1, (int) ceil($totalLogs / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $conn->prepare("SELECT a.log_id, a.user_id, a.action, a.description, a.ip_address, a.created_at,
                               u.username, u.full_name" . $fromSql . $whereSql . " ORDER BY a.created_at DESC LIMIT ? OFFSET ?");
$index = 1;
foreach ($queryParams as $param) {
    $stmt->bindValue($index++, $param, PDO::PARAM_STR);
}
$stmt->bindValue($index++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($index, $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Actual action totals for the overview cards.
$actionTotals = ['login' => 0, 'create' => 0, 'update' => 0, 'delete' => 0];
foreach ($conn->query("SELECT action, COUNT(*) as count FROM activity_logs GROUP BY action")->fetchAll(PDO::FETCH_ASSOC) as $actionRow) {
    $actionName = strtoupper((string) ($actionRow['action'] ?? ''));
    $count = (int) $actionRow['count'];
    if (str_starts_with($actionName, 'LOGIN')) $actionTotals['login'] += $count;
    elseif (str_starts_with($actionName, 'CREATE')) $actionTotals['create'] += $count;
    elseif (str_starts_with($actionName, 'UPDATE')) $actionTotals['update'] += $count;
    elseif (str_starts_with($actionName, 'DELETE')) $actionTotals['delete'] += $count;
}

$filterParams = [];
if ($searchTerm !== '') $filterParams['q'] = $searchTerm;
if ($actionFilter !== '') $filterParams['action'] = $actionFilter;
$paginationStart = max(1, $page - 2);
$paginationEnd = min($totalPages, $page + 2);

include_once '../components/layout/admin-header.php';
include_once '../components/layout/admin-sidebar.php';
include_once '../components/layout/admin-topbar.php';
?>

<main class="main-content admin-dashboard admin-activity-logs" id="main-content">
    <section class="activity-page-heading" aria-labelledby="activity-title">
        <div><span class="dashboard-eyebrow"><i></i> ADMINISTRATION / AUDIT TRAIL</span><h1 id="activity-title">Activity logs<span>.</span></h1><p>Review account and system events recorded across HMS.</p></div>
        <div class="activity-heading-note"><span class="activity-note-icon"><svg viewBox="0 0 24 24"><path d="M12 8v4l2.5 2M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 4v5h-5"/></svg></span><span><strong><?php echo number_format($totalLogs); ?> total events</strong><small>all recorded activity</small></span></div>
    </section>

    <section class="activity-metrics" aria-label="Audit event totals">
        <article class="kpi-card kpi-blue"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M12 3 20 7v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4Z"/><path d="M12 8v4M12 16h.01"/></svg></span><span class="kpi-tag">TOTAL</span></div><div class="kpi-value"><?php echo number_format($totalLogs); ?></div><div class="kpi-label">Total events</div><div class="kpi-foot"><span class="kpi-dot"></span>All audit records</div></article>
        <article class="kpi-card kpi-green"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg></span><span class="kpi-tag">LOGINS</span></div><div class="kpi-value"><?php echo number_format($actionTotals['login']); ?></div><div class="kpi-label">Sign-ins</div><div class="kpi-foot"><span class="kpi-dot"></span>Recorded login events</div></article>
        <article class="kpi-card kpi-violet"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></span><span class="kpi-tag">CREATED</span></div><div class="kpi-value"><?php echo number_format($actionTotals['create']); ?></div><div class="kpi-label">Created</div><div class="kpi-foot"><span class="kpi-dot"></span>Create actions</div></article>
        <article class="kpi-card kpi-gold"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.6 9a7 7 0 0 1 11.6-2L20 12M4 12l2.8 5a7 7 0 0 0 11.6-2"/></svg></span><span class="kpi-tag">UPDATED</span></div><div class="kpi-value"><?php echo number_format($actionTotals['update']); ?></div><div class="kpi-label">Updated</div><div class="kpi-foot"><span class="kpi-dot"></span>Update actions</div></article>
        <article class="kpi-card kpi-red"><div class="kpi-top"><span class="kpi-icon"><svg viewBox="0 0 24 24"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"/></svg></span><span class="kpi-tag">DELETED</span></div><div class="kpi-value"><?php echo number_format($actionTotals['delete']); ?></div><div class="kpi-label">Deleted</div><div class="kpi-foot"><span class="kpi-dot"></span>Delete actions</div></article>
    </section>

    <section class="activity-directory" aria-labelledby="activity-directory-title">
        <div class="activity-directory-heading"><div><span class="panel-kicker">SYSTEM AUDIT</span><h2 id="activity-directory-title">Event history</h2><p>Search actor, action, details or IP address.</p></div><span class="activity-page-count">Page <strong><?php echo number_format($page); ?></strong> of <?php echo number_format($totalPages); ?></span></div>
        <form class="activity-filters" method="GET" action="activity-logs.php" role="search">
            <label class="activity-search-field"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg><span class="visually-hidden">Search activity logs</span><input type="search" name="q" value="<?php echo htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search actor, action, description or IP" autocomplete="off"></label>
            <label class="visually-hidden" for="action-filter">Filter by action</label><select name="action" id="action-filter" class="activity-action-filter"><option value="">All actions</option><?php foreach (['login' => 'Sign-ins', 'logout' => 'Sign-outs', 'create' => 'Created', 'update' => 'Updated', 'delete' => 'Deleted', 'other' => 'Other actions'] as $actionValue => $actionLabel): ?><option value="<?php echo htmlspecialchars($actionValue, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $actionFilter === $actionValue ? 'selected' : ''; ?>><?php echo htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8'); ?></option><?php endforeach; ?></select>
            <button type="submit" class="activity-apply-button">Apply filters <span aria-hidden="true">→</span></button>
            <?php if ($searchTerm !== '' || $actionFilter !== ''): ?><a href="activity-logs.php" class="activity-clear-link">Clear</a><?php endif; ?>
        </form>

        <div class="activity-table-wrap">
            <?php if (count($logs) > 0): ?>
                <table class="activity-table">
                    <thead><tr><th scope="col">Event</th><th scope="col">Actor</th><th scope="col">Action</th><th scope="col">Description</th><th scope="col">IP address</th><th scope="col">Date / time</th></tr></thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <?php
                            $actionName = (string) ($log['action'] ?? 'OTHER');
                            $actionPrefix = strtoupper(explode('_', $actionName)[0]);
                            $actionClass = in_array($actionPrefix, ['LOGIN', 'LOGOUT', 'CREATE', 'UPDATE', 'DELETE'], true) ? strtolower($actionPrefix) : 'other';
                            $actorName = (string) ($log['full_name'] ?? $log['username'] ?? 'Unknown user');
                            $actorInitial = strtoupper(substr($actorName, 0, 1));
                            $createdTimestamp = !empty($log['created_at']) ? strtotime($log['created_at']) : false;
                            ?>
                            <tr>
                                <td><span class="activity-log-id">#<?php echo number_format((int) $log['log_id']); ?></span></td>
                                <td><div class="activity-actor"><span class="activity-avatar" aria-hidden="true"><?php echo htmlspecialchars($actorInitial, ENT_QUOTES, 'UTF-8'); ?></span><span><strong><?php echo htmlspecialchars($actorName, ENT_QUOTES, 'UTF-8'); ?></strong><small><?php echo htmlspecialchars($log['username'] ?? 'System', ENT_QUOTES, 'UTF-8'); ?></small></span></div></td>
                                <td><span class="activity-action action-<?php echo htmlspecialchars($actionClass, ENT_QUOTES, 'UTF-8'); ?>"><i></i><?php echo htmlspecialchars($actionName, ENT_QUOTES, 'UTF-8'); ?></span></td>
                                <td><span class="activity-description"><?php echo htmlspecialchars($log['description'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></span></td>
                                <td><span class="activity-ip"><?php echo htmlspecialchars($log['ip_address'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></span></td>
                                <td><time class="activity-time" <?php echo $createdTimestamp ? 'datetime="' . htmlspecialchars(date('c', $createdTimestamp), ENT_QUOTES, 'UTF-8') . '"' : ''; ?>><?php echo $createdTimestamp ? htmlspecialchars(date('M d, Y · H:i:s', $createdTimestamp), ENT_QUOTES, 'UTF-8') : '—'; ?></time></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="activity-empty"><span class="activity-empty-icon"><svg viewBox="0 0 24 24"><path d="M12 8v4l2.5 2M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 4v5h-5"/></svg></span><strong><?php echo ($searchTerm !== '' || $actionFilter !== '') ? 'No matching activity' : 'No activity recorded yet'; ?></strong><p><?php echo ($searchTerm !== '' || $actionFilter !== '') ? 'Try adjusting your search or action filter.' : 'System events will appear here as they are recorded.'; ?></p><?php if ($searchTerm !== '' || $actionFilter !== ''): ?><a href="activity-logs.php">Clear filters</a><?php endif; ?></div>
            <?php endif; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="activity-pagination" aria-label="Activity log pages">
                <?php if ($page > 1): ?>
                    <?php $firstParams = $filterParams; $firstParams['page'] = 1; $previousParams = $filterParams; $previousParams['page'] = $page - 1; ?>
                    <a href="?<?php echo htmlspecialchars(http_build_query($firstParams), ENT_QUOTES, 'UTF-8'); ?>" aria-label="First page">« First</a>
                    <a href="?<?php echo htmlspecialchars(http_build_query($previousParams), ENT_QUOTES, 'UTF-8'); ?>" aria-label="Previous page">‹ Prev</a>
                <?php endif; ?>
                <?php for ($pageNumber = $paginationStart; $pageNumber <= $paginationEnd; $pageNumber++): ?>
                    <?php $pageParams = $filterParams; $pageParams['page'] = $pageNumber; ?>
                    <?php if ($pageNumber === $page): ?><span class="is-current" aria-current="page"><?php echo number_format($pageNumber); ?></span><?php else: ?><a href="?<?php echo htmlspecialchars(http_build_query($pageParams), ENT_QUOTES, 'UTF-8'); ?>"><?php echo number_format($pageNumber); ?></a><?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <?php $nextParams = $filterParams; $nextParams['page'] = $page + 1; $lastParams = $filterParams; $lastParams['page'] = $totalPages; ?>
                    <a href="?<?php echo htmlspecialchars(http_build_query($nextParams), ENT_QUOTES, 'UTF-8'); ?>" aria-label="Next page">Next ›</a>
                    <a href="?<?php echo htmlspecialchars(http_build_query($lastParams), ENT_QUOTES, 'UTF-8'); ?>" aria-label="Last page">Last »</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
        <div class="activity-table-footer"><span>Showing <?php echo number_format(count($logs)); ?> of <?php echo number_format($totalLogs); ?> matching events</span><span>Newest activity appears first.</span></div>
    </section>
</main>

<?php include_once '../components/layout/admin-footer.php'; ?>

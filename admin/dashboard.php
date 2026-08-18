<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
$pdo = get_db();

$totalUsers   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$totalToilets = (int)$pdo->query("SELECT COUNT(*) FROM toilets WHERE is_active = 1")->fetchColumn();
$activeSessions = (int)$pdo->query("SELECT COUNT(*) FROM toilet_sessions WHERE status = 'active'")->fetchColumn();
$totalSessions  = (int)$pdo->query("SELECT COUNT(*) FROM toilet_sessions")->fetchColumn();

$recent = $pdo->query(
    "SELECT ts.*, t.code AS toilet_code, t.name AS toilet_name, u.full_name AS user_name
     FROM toilet_sessions ts
     INNER JOIN toilets t ON t.id = ts.toilet_id
     INNER JOIN users u ON u.id = ts.user_id
     ORDER BY ts.checkin_time DESC
     LIMIT 8"
)->fetchAll();

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="mt-0">Admin Dashboard</h1>
        <p class="page-subtitle mt-0">Overview of the toilet cleanliness monitoring system</p>
    </div>
</div>

<div class="grid grid-4">
    <div class="stat-card">
        <div class="stat-value"><?= $totalUsers ?></div>
        <div class="stat-label">Student / User Accounts</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= $totalToilets ?></div>
        <div class="stat-label">Active Toilets</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= $activeSessions ?></div>
        <div class="stat-label">Currently Checked In</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= $totalSessions ?></div>
        <div class="stat-label">Total Visit Records</div>
    </div>
</div>

<h2>Quick Actions</h2>
<div class="grid grid-3">
    <a href="<?= BASE_URL ?>/admin/user_form.php" class="btn btn-primary">+ Add Student / User</a>
    <a href="<?= BASE_URL ?>/admin/toilet_form.php" class="btn btn-primary">+ Add Toilet</a>
    <a href="<?= BASE_URL ?>/admin/history.php" class="btn btn-secondary">View Full History</a>
</div>

<h2>Recent Activity</h2>
<?php if (!$recent): ?>
    <div class="empty-state">No check-in activity yet.</div>
<?php else: ?>
<div class="table-wrap">
<table>
    <thead>
        <tr>
            <th>Toilet</th>
            <th>User</th>
            <th>Check In</th>
            <th>Check Out</th>
            <th>Status</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($recent as $r): ?>
        <tr>
            <td><?= e($r['toilet_code']) ?> &ndash; <?= e($r['toilet_name']) ?></td>
            <td><?= e($r['user_name']) ?></td>
            <td><?= format_datetime($r['checkin_time']) ?></td>
            <td><?= $r['checkout_time'] ? format_datetime($r['checkout_time']) : '<span class="text-muted">Pending</span>' ?></td>
            <td>
                <?php if ($r['status'] === 'active'): ?>
                    <span class="badge badge-active">Active</span>
                <?php else: ?>
                    <span class="badge badge-completed">Completed</span>
                <?php endif; ?>
            </td>
            <td><a href="<?= BASE_URL ?>/admin/session_detail.php?id=<?= $r['id'] ?>">View</a></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

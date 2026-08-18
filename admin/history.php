<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
$pdo = get_db();

$toiletId = (int)($_GET['toilet_id'] ?? 0);
$userId   = (int)($_GET['user_id'] ?? 0);
$status   = $_GET['status'] ?? '';
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo   = trim($_GET['date_to'] ?? '');

$where = [];
$params = [];

if ($toiletId) {
    $where[] = 'ts.toilet_id = ?';
    $params[] = $toiletId;
}
if ($userId) {
    $where[] = 'ts.user_id = ?';
    $params[] = $userId;
}
if ($status === 'active' || $status === 'completed') {
    $where[] = 'ts.status = ?';
    $params[] = $status;
}
if ($dateFrom !== '') {
    $where[] = 'DATE(ts.checkin_time) >= ?';
    $params[] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = 'DATE(ts.checkin_time) <= ?';
    $params[] = $dateTo;
}

$sql = "SELECT ts.*, t.code AS toilet_code, t.name AS toilet_name, u.full_name AS user_name, u.username
        FROM toilet_sessions ts
        INNER JOIN toilets t ON t.id = ts.toilet_id
        INNER JOIN users u ON u.id = ts.user_id";
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY ts.checkin_time DESC LIMIT 300';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sessions = $stmt->fetchAll();

$toilets = $pdo->query('SELECT * FROM toilets ORDER BY code')->fetchAll();
$users = $pdo->query("SELECT * FROM users WHERE role = 'student' ORDER BY full_name")->fetchAll();

$pageTitle = 'Full History';
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Complete Check-In / Check-Out History</h1>
<p class="page-subtitle">All toilets, all users. Showing up to 300 most recent matching records.</p>

<form method="get" action="" class="filter-bar">
    <div class="form-group">
        <label for="toilet_id">Toilet</label>
        <select id="toilet_id" name="toilet_id">
            <option value="">All Toilets</option>
            <?php foreach ($toilets as $t): ?>
                <option value="<?= $t['id'] ?>" <?= $toiletId === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['code']) ?> &ndash; <?= e($t['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="user_id">Student / User</label>
        <select id="user_id" name="user_id">
            <option value="">All Users</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= $u['id'] ?>" <?= $userId === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">Any</option>
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active (checked in)</option>
            <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
        </select>
    </div>
    <div class="form-group">
        <label for="date_from">From</label>
        <input type="date" id="date_from" name="date_from" value="<?= e($dateFrom) ?>">
    </div>
    <div class="form-group">
        <label for="date_to">To</label>
        <input type="date" id="date_to" name="date_to" value="<?= e($dateTo) ?>">
    </div>
    <button type="submit" class="btn btn-secondary">Filter</button>
    <a href="<?= BASE_URL ?>/admin/history.php" class="btn btn-secondary">Reset</a>
</form>

<?php if (!$sessions): ?>
    <div class="empty-state">No records match your filters.</div>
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
        <?php foreach ($sessions as $s): ?>
        <tr>
            <td><?= e($s['toilet_code']) ?> &ndash; <?= e($s['toilet_name']) ?></td>
            <td><?= e($s['user_name']) ?> <span class="text-muted">(<?= e($s['username']) ?>)</span></td>
            <td><?= format_datetime($s['checkin_time']) ?></td>
            <td><?= $s['checkout_time'] ? format_datetime($s['checkout_time']) : '<span class="text-muted">Pending</span>' ?></td>
            <td>
                <?php if ($s['status'] === 'active'): ?>
                    <span class="badge badge-active">Active</span>
                <?php else: ?>
                    <span class="badge badge-completed">Completed</span>
                <?php endif; ?>
            </td>
            <td><a href="<?= BASE_URL ?>/admin/session_detail.php?id=<?= $s['id'] ?>">View Details</a></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

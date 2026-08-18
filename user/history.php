<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('student');
$user = current_user();
$pdo = get_db();

$myToilets = get_user_toilets($user['id']);
$myToiletIds = array_column($myToilets, 'id');

if (!$myToiletIds) {
    $pageTitle = 'History';
    require_once __DIR__ . '/../includes/header.php';
    echo '<h1>History</h1><div class="empty-state">You are not assigned to any toilet yet.</div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$toiletFilter = (int)($_GET['toilet_id'] ?? 0);
if ($toiletFilter && !in_array($toiletFilter, $myToiletIds, true)) {
    $toiletFilter = 0; // ignore attempts to view a toilet not assigned to them
}

$placeholders = implode(',', array_fill(0, count($myToiletIds), '?'));
$params = $myToiletIds;

$sql = "SELECT ts.*, t.code AS toilet_code, t.name AS toilet_name, u.full_name AS user_name
        FROM toilet_sessions ts
        INNER JOIN toilets t ON t.id = ts.toilet_id
        INNER JOIN users u ON u.id = ts.user_id
        WHERE ts.toilet_id IN ($placeholders)";

if ($toiletFilter) {
    $sql .= ' AND ts.toilet_id = ?';
    $params[] = $toiletFilter;
}
$sql .= ' ORDER BY ts.checkin_time DESC LIMIT 100';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$history = $stmt->fetchAll();

$pageTitle = 'History';
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Visit History</h1>
<p class="page-subtitle">History for toilet(s) assigned to you, visible to everyone sharing that toilet.</p>

<form method="get" action="" class="filter-bar">
    <div class="form-group">
        <label for="toilet_id">Toilet</label>
        <select id="toilet_id" name="toilet_id" onchange="this.form.submit()">
            <option value="">All my toilets</option>
            <?php foreach ($myToilets as $t): ?>
                <option value="<?= $t['id'] ?>" <?= $toiletFilter === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['code']) ?> &ndash; <?= e($t['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<?php if (!$history): ?>
    <div class="empty-state">No visit records yet.</div>
<?php else: ?>
    <?php foreach ($history as $s): ?>
        <?php
            $inPhotos = get_session_photos($s['id'], 'checkin');
            $outPhotos = get_session_photos($s['id'], 'checkout');
        ?>
        <div class="session-entry">
            <div class="session-entry-head">
                <span class="who"><?= e($s['toilet_code']) ?> &mdash; <?= e($s['user_name']) ?></span>
                <?php if ($s['status'] === 'active'): ?>
                    <span class="badge badge-active">Active</span>
                <?php else: ?>
                    <span class="badge badge-completed">Completed</span>
                <?php endif; ?>
            </div>
            <div class="session-cols">
                <div>
                    <div class="session-col-title">Check In &middot; <?= format_datetime($s['checkin_time']) ?></div>
                    <?php if ($s['checkin_comment']): ?>
                        <div class="comment-box"><?= nl2br(e($s['checkin_comment'])) ?></div>
                    <?php endif; ?>
                    <?php if ($inPhotos): ?>
                        <div class="photo-grid">
                            <?php foreach ($inPhotos as $p): ?>
                                <a href="<?= UPLOAD_URL ?>/<?= e($p['file_path']) ?>" target="_blank"><img src="<?= UPLOAD_URL ?>/<?= e($p['file_path']) ?>" alt="Before"></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="session-col-title">Check Out <?= $s['checkout_time'] ? '&middot; ' . format_datetime($s['checkout_time']) : '' ?></div>
                    <?php if ($s['status'] === 'completed'): ?>
                        <?php if ($s['checkout_comment']): ?>
                            <div class="comment-box"><?= nl2br(e($s['checkout_comment'])) ?></div>
                        <?php endif; ?>
                        <?php if ($outPhotos): ?>
                            <div class="photo-grid">
                                <?php foreach ($outPhotos as $p): ?>
                                    <a href="<?= UPLOAD_URL ?>/<?= e($p['file_path']) ?>" target="_blank"><img src="<?= UPLOAD_URL ?>/<?= e($p['file_path']) ?>" alt="After"></a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="text-muted">Not checked out yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

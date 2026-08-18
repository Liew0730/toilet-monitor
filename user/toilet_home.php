<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('student');
$user = current_user();
$pdo = get_db();

$toiletId = (int)($_GET['toilet_id'] ?? 0);

if (!user_can_access_toilet($user['id'], $toiletId)) {
    set_flash('error', 'You are not assigned to that toilet.');
    redirect(BASE_URL . '/user/dashboard.php');
}

$stmt = $pdo->prepare('SELECT * FROM toilets WHERE id = ? AND is_active = 1');
$stmt->execute([$toiletId]);
$toilet = $stmt->fetch();
if (!$toilet) {
    set_flash('error', 'Toilet not found or no longer active.');
    redirect(BASE_URL . '/user/dashboard.php');
}

$myActiveHere = null;
$stmt = $pdo->prepare(
    "SELECT * FROM toilet_sessions WHERE toilet_id = ? AND user_id = ? AND status = 'active' LIMIT 1"
);
$stmt->execute([$toiletId, $user['id']]);
$myActiveHere = $stmt->fetch() ?: null;

$myActiveElsewhere = null;
if (!$myActiveHere) {
    $elsewhere = get_active_session_for_user($user['id']);
    if ($elsewhere && (int)$elsewhere['toilet_id'] !== $toiletId) {
        $myActiveElsewhere = $elsewhere;
    }
}

// Shared history: everyone assigned to this toilet can see past visits.
$historyStmt = $pdo->prepare(
    "SELECT ts.*, u.full_name AS user_name
     FROM toilet_sessions ts
     INNER JOIN users u ON u.id = ts.user_id
     WHERE ts.toilet_id = ?
     ORDER BY ts.checkin_time DESC
     LIMIT 25"
);
$historyStmt->execute([$toiletId]);
$history = $historyStmt->fetchAll();

$pageTitle = $toilet['code'] . ' - ' . $toilet['name'];
require_once __DIR__ . '/../includes/header.php';
?>

<p><a href="<?= BASE_URL ?>/user/dashboard.php">&larr; Back to My Toilets</a></p>

<div class="page-header">
    <div>
        <span class="toilet-code"><?= e($toilet['code']) ?></span>
        <h1 class="mt-0"><?= e($toilet['name']) ?></h1>
        <p class="page-subtitle mt-0"><?= e($toilet['location'] ?: '') ?></p>
    </div>
</div>

<div class="card">
    <?php if ($myActiveHere): ?>
        <h3>You are currently checked in here</h3>
        <p>Checked in at <strong><?= format_datetime($myActiveHere['checkin_time']) ?></strong></p>
        <?php if ($myActiveHere['checkin_comment']): ?>
            <div class="comment-box"><?= nl2br(e($myActiveHere['checkin_comment'])) ?></div>
        <?php endif; ?>
        <div class="photo-grid">
            <?php foreach (get_session_photos($myActiveHere['id'], 'checkin') as $p): ?>
                <img src="<?= UPLOAD_URL ?>/<?= e($p['file_path']) ?>" alt="Check-in photo">
            <?php endforeach; ?>
        </div>
        <div class="actions" style="margin-top:14px;">
            <a href="<?= BASE_URL ?>/user/checkout.php?toilet_id=<?= $toiletId ?>" class="btn btn-warning">Check Out</a>
        </div>
    <?php elseif ($myActiveElsewhere): ?>
        <div class="alert alert-error">
            You already have an active check-in at <strong><?= e($myActiveElsewhere['toilet_code']) ?></strong>.
            You must check out there before checking in to another toilet.
        </div>
        <a href="<?= BASE_URL ?>/user/toilet_home.php?toilet_id=<?= $myActiveElsewhere['toilet_id'] ?>" class="btn btn-secondary">Go to <?= e($myActiveElsewhere['toilet_code']) ?></a>
    <?php else: ?>
        <h3>Ready to start a visit?</h3>
        <p class="text-muted">Click Check In when you arrive at this toilet, and Check Out before you leave.</p>
        <a href="<?= BASE_URL ?>/user/checkin.php?toilet_id=<?= $toiletId ?>" class="btn btn-primary">Check In</a>
    <?php endif; ?>
</div>

<h2>Recent History for <?= e($toilet['code']) ?></h2>
<p class="page-subtitle mt-0">Visible to all students assigned to this toilet.</p>

<?php if (!$history): ?>
    <div class="empty-state">No visits recorded yet for this toilet.</div>
<?php else: ?>
    <?php foreach ($history as $s): ?>
        <?php
            $inPhotos = get_session_photos($s['id'], 'checkin');
            $outPhotos = get_session_photos($s['id'], 'checkout');
        ?>
        <div class="session-entry">
            <div class="session-entry-head">
                <span class="who"><?= e(date('d M Y', strtotime($s['checkin_time']))) ?> &mdash; <?= e($s['user_name']) ?></span>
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
    <p><a href="<?= BASE_URL ?>/user/history.php?toilet_id=<?= $toiletId ?>">View full history for this toilet &rarr;</a></p>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

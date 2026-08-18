<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
$pdo = get_db();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT ts.*, t.code AS toilet_code, t.name AS toilet_name, t.location,
            u.full_name AS user_name, u.username
     FROM toilet_sessions ts
     INNER JOIN toilets t ON t.id = ts.toilet_id
     INNER JOIN users u ON u.id = ts.user_id
     WHERE ts.id = ?"
);
$stmt->execute([$id]);
$session = $stmt->fetch();

if (!$session) {
    set_flash('error', 'Record not found.');
    redirect(BASE_URL . '/admin/history.php');
}

$checkinPhotos = get_session_photos($id, 'checkin');
$checkoutPhotos = get_session_photos($id, 'checkout');

$pageTitle = 'Visit Detail';
require_once __DIR__ . '/../includes/header.php';
?>

<p><a href="<?= BASE_URL ?>/admin/history.php">&larr; Back to History</a></p>

<div class="page-header">
    <div>
        <h1 class="mt-0"><?= e($session['toilet_code']) ?> &ndash; <?= e($session['toilet_name']) ?></h1>
        <p class="page-subtitle mt-0"><?= e($session['location'] ?: '') ?></p>
    </div>
    <?php if ($session['status'] === 'active'): ?>
        <span class="badge badge-active">Active &mdash; not yet checked out</span>
    <?php else: ?>
        <span class="badge badge-completed">Completed</span>
    <?php endif; ?>
</div>

<div class="card">
    <p><strong>Student / User:</strong> <?= e($session['user_name']) ?> (<?= e($session['username']) ?>)</p>

    <div class="session-cols">
        <div>
            <div class="session-col-title">Check-In</div>
            <p><strong>Date/Time:</strong> <?= format_datetime($session['checkin_time']) ?></p>
            <?php if ($session['checkin_comment']): ?>
                <div class="comment-box"><?= nl2br(e($session['checkin_comment'])) ?></div>
            <?php else: ?>
                <p class="text-muted">No comment left.</p>
            <?php endif; ?>
            <?php if ($checkinPhotos): ?>
                <div class="photo-grid">
                    <?php foreach ($checkinPhotos as $p): ?>
                        <a href="<?= UPLOAD_URL ?>/<?= e($p['file_path']) ?>" target="_blank">
                            <img src="<?= UPLOAD_URL ?>/<?= e($p['file_path']) ?>" alt="Check-in photo">
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted">No photos uploaded.</p>
            <?php endif; ?>
        </div>

        <div>
            <div class="session-col-title">Check-Out</div>
            <?php if ($session['status'] === 'completed'): ?>
                <p><strong>Date/Time:</strong> <?= format_datetime($session['checkout_time']) ?></p>
                <?php if ($session['checkout_comment']): ?>
                    <div class="comment-box"><?= nl2br(e($session['checkout_comment'])) ?></div>
                <?php else: ?>
                    <p class="text-muted">No comment left.</p>
                <?php endif; ?>
                <?php if ($checkoutPhotos): ?>
                    <div class="photo-grid">
                        <?php foreach ($checkoutPhotos as $p): ?>
                            <a href="<?= UPLOAD_URL ?>/<?= e($p['file_path']) ?>" target="_blank">
                                <img src="<?= UPLOAD_URL ?>/<?= e($p['file_path']) ?>" alt="Check-out photo">
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No photos uploaded.</p>
                <?php endif; ?>
            <?php else: ?>
                <p class="text-muted">Not checked out yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

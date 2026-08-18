<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('student');
$user = current_user();

$toilets = get_user_toilets($user['id']);
$activeSession = get_active_session_for_user($user['id']);

// If exactly one toilet is assigned and there's no active session pulling
// attention elsewhere, take the student straight to it.
if (count($toilets) === 1 && !$activeSession) {
    redirect(BASE_URL . '/user/toilet_home.php?toilet_id=' . $toilets[0]['id']);
}

$pageTitle = 'My Toilets';
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Welcome, <?= e($user['full_name']) ?></h1>
<p class="page-subtitle">Select a toilet to check in or check out.</p>

<?php if ($activeSession): ?>
    <div class="alert alert-info">
        You currently have an active check-in at <strong><?= e($activeSession['toilet_code']) ?> &ndash; <?= e($activeSession['toilet_name']) ?></strong>
        since <?= format_datetime($activeSession['checkin_time']) ?>.
        <a href="<?= BASE_URL ?>/user/toilet_home.php?toilet_id=<?= $activeSession['toilet_id'] ?>">Go check out &rarr;</a>
    </div>
<?php endif; ?>

<?php if (!$toilets): ?>
    <div class="empty-state">You have not been assigned to any toilet yet. Please contact your administrator.</div>
<?php else: ?>
<div class="grid grid-3">
    <?php foreach ($toilets as $t): ?>
        <div class="toilet-card">
            <span class="toilet-code"><?= e($t['code']) ?></span>
            <h3><?= e($t['name']) ?></h3>
            <div class="toilet-location"><?= e($t['location'] ?: '') ?></div>
            <a href="<?= BASE_URL ?>/user/toilet_home.php?toilet_id=<?= $t['id'] ?>" class="btn btn-primary">Open</a>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

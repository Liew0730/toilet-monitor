<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
$pdo = get_db();

$userId = (int)($_GET['user_id'] ?? $_POST['user_id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'student'");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('error', 'User not found.');
    redirect(BASE_URL . '/admin/users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $selectedToilets = array_map('intval', $_POST['toilet_ids'] ?? []);

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM user_toilets WHERE user_id = ?')->execute([$userId]);

        if ($selectedToilets) {
            $ins = $pdo->prepare('INSERT INTO user_toilets (user_id, toilet_id) VALUES (?, ?)');
            foreach (array_unique($selectedToilets) as $toiletId) {
                $ins->execute([$userId, $toiletId]);
            }
        }
        $pdo->commit();
        set_flash('success', 'Toilet assignments updated for ' . $user['full_name'] . '.');
        redirect(BASE_URL . '/admin/users.php');
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('error', 'Could not update assignments. Please try again.');
    }
}

$allToilets = $pdo->query('SELECT * FROM toilets WHERE is_active = 1 ORDER BY code')->fetchAll();

$assignedStmt = $pdo->prepare('SELECT toilet_id FROM user_toilets WHERE user_id = ?');
$assignedStmt->execute([$userId]);
$assignedIds = array_column($assignedStmt->fetchAll(), 'toilet_id');

$pageTitle = 'Assign Toilets';
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Assign Toilets</h1>
<p class="page-subtitle">Choose which toilet(s) <strong><?= e($user['full_name']) ?></strong> (<?= e($user['username']) ?>) is responsible for.</p>

<div class="card" style="max-width:640px;">
    <?php if (!$allToilets): ?>
        <p class="text-muted">No active toilets available. <a href="<?= BASE_URL ?>/admin/toilet_form.php">Add a toilet first</a>.</p>
    <?php else: ?>
    <form method="post" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="user_id" value="<?= $userId ?>">

        <div class="form-group">
            <label>Toilets</label>
            <div class="checkbox-list">
                <?php foreach ($allToilets as $t): ?>
                    <label>
                        <input type="checkbox" name="toilet_ids[]" value="<?= $t['id'] ?>" <?= in_array($t['id'], $assignedIds) ? 'checked' : '' ?>>
                        <?= e($t['code']) ?> &ndash; <?= e($t['name']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Save Assignments</button>
            <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

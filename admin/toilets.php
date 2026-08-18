<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
$pdo = get_db();

$toilets = $pdo->query(
    "SELECT t.*,
        (SELECT COUNT(*) FROM user_toilets ut WHERE ut.toilet_id = t.id) AS user_count,
        (SELECT COUNT(*) FROM toilet_sessions ts WHERE ts.toilet_id = t.id AND ts.status = 'active') AS active_count
     FROM toilets t
     ORDER BY t.code"
)->fetchAll();

$pageTitle = 'Manage Toilets';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="mt-0">Manage Toilets</h1>
        <p class="page-subtitle mt-0">Add and maintain the master list of toilet names/numbers.</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/toilet_form.php" class="btn btn-primary">+ Add Toilet</a>
</div>

<?php if (!$toilets): ?>
    <div class="empty-state">No toilets have been added yet.</div>
<?php else: ?>
<div class="table-wrap">
<table>
    <thead>
        <tr>
            <th>Code</th>
            <th>Name</th>
            <th>Location</th>
            <th>Assigned Users</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($toilets as $t): ?>
        <tr>
            <td><span class="toilet-code"><?= e($t['code']) ?></span></td>
            <td><?= e($t['name']) ?></td>
            <td><?= e($t['location'] ?: '-') ?></td>
            <td><?= (int)$t['user_count'] ?> user(s)</td>
            <td>
                <?= $t['is_active'] ? '<span class="badge badge-completed">Active</span>' : '<span class="badge badge-active">Inactive</span>' ?>
                <?php if ($t['active_count'] > 0): ?><span class="badge badge-active">In use</span><?php endif; ?>
            </td>
            <td class="actions">
                <a class="btn btn-sm btn-secondary" href="<?= BASE_URL ?>/admin/toilet_form.php?id=<?= $t['id'] ?>">Edit</a>
                <form method="post" action="<?= BASE_URL ?>/admin/toilet_delete.php" onsubmit="return confirm('Remove this toilet? Visit history will be preserved.');" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

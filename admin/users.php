<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
$pdo = get_db();

$search = trim($_GET['q'] ?? '');

$sql = "SELECT u.*,
        (SELECT COUNT(*) FROM user_toilets ut WHERE ut.user_id = u.id) AS toilet_count
        FROM users u WHERE u.role = 'student'";
$params = [];
if ($search !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR u.username LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= ' ORDER BY u.full_name';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="mt-0">Manage Students / Users</h1>
        <p class="page-subtitle mt-0">Create accounts and assign toilets to each student.</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/user_form.php" class="btn btn-primary">+ Add User</a>
</div>

<form method="get" action="" class="filter-bar">
    <div class="form-group">
        <label for="q">Search</label>
        <input type="text" id="q" name="q" placeholder="Name or username" value="<?= e($search) ?>">
    </div>
    <button type="submit" class="btn btn-secondary">Search</button>
    <?php if ($search): ?><a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-secondary">Clear</a><?php endif; ?>
</form>

<?php if (!$users): ?>
    <div class="empty-state">No users found.</div>
<?php else: ?>
<div class="table-wrap">
<table>
    <thead>
        <tr>
            <th>Full Name</th>
            <th>Username</th>
            <th>Assigned Toilets</th>
            <th>Status</th>
            <th>Created</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
            <td><?= e($u['full_name']) ?></td>
            <td><?= e($u['username']) ?></td>
            <td><?= (int)$u['toilet_count'] ?> toilet(s)</td>
            <td><?= $u['is_active'] ? '<span class="badge badge-completed">Active</span>' : '<span class="badge badge-active">Inactive</span>' ?></td>
            <td><?= format_datetime($u['created_at']) ?></td>
            <td class="actions">
                <a class="btn btn-sm btn-secondary" href="<?= BASE_URL ?>/admin/assign_toilets.php?user_id=<?= $u['id'] ?>">Assign Toilets</a>
                <a class="btn btn-sm btn-secondary" href="<?= BASE_URL ?>/admin/user_form.php?id=<?= $u['id'] ?>">Edit</a>
                <form method="post" action="<?= BASE_URL ?>/admin/user_delete.php" onsubmit="return confirm('Delete this user? Their check-in/out history will be preserved but access will be removed.');" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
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

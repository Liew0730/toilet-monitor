<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
$pdo = get_db();

$editId = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);
$existing = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM toilets WHERE id = ?');
    $stmt->execute([$editId]);
    $existing = $stmt->fetch();
    if (!$existing) {
        set_flash('error', 'Toilet not found.');
        redirect(BASE_URL . '/admin/toilets.php');
    }
}

$errors = [];
$values = [
    'code'      => $existing['code'] ?? '',
    'name'      => $existing['name'] ?? '',
    'location'  => $existing['location'] ?? '',
    'is_active' => $existing['is_active'] ?? 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $values['code']     = trim($_POST['code'] ?? '');
    $values['name']     = trim($_POST['name'] ?? '');
    $values['location'] = trim($_POST['location'] ?? '');
    $values['is_active'] = isset($_POST['is_active']) ? 1 : 0;

    if ($values['code'] === '') {
        $errors[] = 'Toilet code/number is required (e.g. T01).';
    }
    if ($values['name'] === '') {
        $errors[] = 'Toilet name is required.';
    }

    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM toilets WHERE code = ? AND id != ?');
        $check->execute([$values['code'], $editId]);
        if ($check->fetch()) {
            $errors[] = 'That toilet code is already in use.';
        }
    }

    if (!$errors) {
        if ($editId) {
            $upd = $pdo->prepare('UPDATE toilets SET code = ?, name = ?, location = ?, is_active = ? WHERE id = ?');
            $upd->execute([$values['code'], $values['name'], $values['location'] ?: null, $values['is_active'], $editId]);
            set_flash('success', 'Toilet updated successfully.');
        } else {
            $ins = $pdo->prepare('INSERT INTO toilets (code, name, location, is_active) VALUES (?, ?, ?, ?)');
            $ins->execute([$values['code'], $values['name'], $values['location'] ?: null, $values['is_active']]);
            set_flash('success', 'Toilet added successfully.');
        }
        redirect(BASE_URL . '/admin/toilets.php');
    }
}

$pageTitle = $existing ? 'Edit Toilet' : 'Add Toilet';
require_once __DIR__ . '/../includes/header.php';
?>

<h1><?= $existing ? 'Edit Toilet' : 'Add New Toilet' ?></h1>
<p class="page-subtitle">Define a toilet name/number that students can be assigned to.</p>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card" style="max-width:520px;">
    <form method="post" action="">
        <?= csrf_field() ?>
        <?php if ($editId): ?><input type="hidden" name="id" value="<?= $editId ?>"><?php endif; ?>

        <div class="form-group">
            <label for="code">Toilet Code / Number</label>
            <input type="text" id="code" name="code" required placeholder="e.g. T01" value="<?= e($values['code']) ?>">
        </div>
        <div class="form-group">
            <label for="name">Toilet Name</label>
            <input type="text" id="name" name="name" required placeholder="e.g. Block A - Level 1 Male Toilet" value="<?= e($values['name']) ?>">
        </div>
        <div class="form-group">
            <label for="location">Location (optional)</label>
            <input type="text" id="location" name="location" placeholder="e.g. Block A, Ground Floor" value="<?= e($values['location']) ?>">
        </div>
        <div class="form-group">
            <label><input type="checkbox" name="is_active" style="width:auto;display:inline-block;margin-right:6px;" <?= $values['is_active'] ? 'checked' : '' ?>> Toilet active</label>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $existing ? 'Save Changes' : 'Add Toilet' ?></button>
            <a href="<?= BASE_URL ?>/admin/toilets.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

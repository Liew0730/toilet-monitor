<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
$pdo = get_db();

$editId = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);
$existing = null;
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'student'");
    $stmt->execute([$editId]);
    $existing = $stmt->fetch();
    if (!$existing) {
        set_flash('error', 'User not found.');
        redirect(BASE_URL . '/admin/users.php');
    }
}

$errors = [];
$values = [
    'full_name' => $existing['full_name'] ?? '',
    'username'  => $existing['username'] ?? '',
    'email'     => $existing['email'] ?? '',
    'is_active' => $existing['is_active'] ?? 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $values['full_name'] = trim($_POST['full_name'] ?? '');
    $values['username']  = trim($_POST['username'] ?? '');
    $values['email']     = trim($_POST['email'] ?? '');
    $values['is_active']  = isset($_POST['is_active']) ? 1 : 0;
    $resetPassword = trim($_POST['reset_password'] ?? '');

    if ($values['full_name'] === '') {
        $errors[] = 'Full name is required.';
    }
    if ($values['username'] === '' || !preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $values['username'])) {
        $errors[] = 'Username must be 3-50 characters (letters, numbers, dot, underscore, dash only).';
    }

    if (!$errors) {
        // Uniqueness check
        $check = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
        $check->execute([$values['username'], $editId]);
        if ($check->fetch()) {
            $errors[] = 'That username is already taken.';
        }
    }

    if (!$errors && $editId && !$resetPassword) {
        // Update without touching password
        $upd = $pdo->prepare(
            'UPDATE users SET full_name = ?, username = ?, email = ?, is_active = ? WHERE id = ?'
        );
        $upd->execute([$values['full_name'], $values['username'], $values['email'] ?: null, $values['is_active'], $editId]);
        set_flash('success', 'User updated successfully.');
        redirect(BASE_URL . '/admin/users.php');
    } elseif (!$errors && $editId && $resetPassword) {
        if (strlen($resetPassword) < 6) {
            $errors[] = 'Reset password must be at least 6 characters.';
        } else {
            $hash = password_hash($resetPassword, PASSWORD_DEFAULT);
            $upd = $pdo->prepare(
                'UPDATE users SET full_name = ?, username = ?, email = ?, is_active = ?, password_hash = ?, must_change_password = 1 WHERE id = ?'
            );
            $upd->execute([$values['full_name'], $values['username'], $values['email'] ?: null, $values['is_active'], $hash, $editId]);
            set_flash('success', 'User updated and password reset. The student will be asked to set a new password on next login.');
            redirect(BASE_URL . '/admin/users.php');
        }
    } elseif (!$errors && !$editId) {
        $initialPassword = $resetPassword !== '' ? $resetPassword : bin2hex(random_bytes(4));
        if (strlen($initialPassword) < 6) {
            $errors[] = 'Initial password must be at least 6 characters.';
        } else {
            $hash = password_hash($initialPassword, PASSWORD_DEFAULT);
            $ins = $pdo->prepare(
                "INSERT INTO users (username, password_hash, full_name, email, role, must_change_password, is_active)
                 VALUES (?, ?, ?, ?, 'student', 1, ?)"
            );
            $ins->execute([$values['username'], $hash, $values['full_name'], $values['email'] ?: null, $values['is_active']]);
            set_flash('success', "User created. Initial password: {$initialPassword} (share this with the student securely; they will be asked to change it on first login).");
            redirect(BASE_URL . '/admin/users.php');
        }
    }
}

$pageTitle = $existing ? 'Edit User' : 'Add User';
require_once __DIR__ . '/../includes/header.php';
?>

<h1><?= $existing ? 'Edit User' : 'Add New User' ?></h1>
<p class="page-subtitle"><?= $existing ? 'Update this student\'s account details.' : 'Create a login for a student. They will set their own password on first login.' ?></p>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card" style="max-width:520px;">
    <form method="post" action="">
        <?= csrf_field() ?>
        <?php if ($editId): ?><input type="hidden" name="id" value="<?= $editId ?>"><?php endif; ?>

        <div class="form-group">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" required value="<?= e($values['full_name']) ?>">
        </div>
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required value="<?= e($values['username']) ?>">
        </div>
        <div class="form-group">
            <label for="email">Email (optional)</label>
            <input type="email" id="email" name="email" value="<?= e($values['email']) ?>">
        </div>
        <div class="form-group">
            <label for="reset_password"><?= $existing ? 'Reset Password (leave blank to keep current password)' : 'Initial Password (leave blank to auto-generate)' ?></label>
            <input type="text" id="reset_password" name="reset_password" placeholder="At least 6 characters">
            <div class="help-text">The student can change this themselves after logging in.</div>
        </div>
        <div class="form-group">
            <label><input type="checkbox" name="is_active" style="width:auto;display:inline-block;margin-right:6px;" <?= $values['is_active'] ? 'checked' : '' ?>> Account active</label>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $existing ? 'Save Changes' : 'Create User' ?></button>
            <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Already logged in? send to the right dashboard.
if (is_logged_in()) {
    redirect(BASE_URL . '/' . (is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php'));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } elseif (attempt_login($username, $password)) {
        if ($_SESSION['user']['must_change_password']) {
            set_flash('info', 'Please set a new password for your account.');
            redirect(BASE_URL . '/change_password.php');
        }
        redirect(BASE_URL . '/' . (is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php'));
    } else {
        $error = 'Invalid username or password, or your account is inactive.';
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>

<div class="login-wrap">
    <div class="login-card">
        <div class="login-logo">🚻</div>
        <h1>Toilet Cleanliness Monitoring</h1>
        <p class="page-subtitle">Sign in with the account provided by your administrator</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

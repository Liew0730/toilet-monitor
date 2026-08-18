<?php
/**
 * Shared page header. Expects optional $pageTitle to be set before include.
 */
$pageTitle = $pageTitle ?? 'Toilet Cleanliness Monitoring System';
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css?v=<?= file_exists(__DIR__ . '/../css/style.css') ? filemtime(__DIR__ . '/../css/style.css') : '1.0' ?>">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?= BASE_URL ?>/<?= $user ? ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php') : 'index.php' ?>">
            🚻 Toilet Monitor
        </a>
        <?php if ($user): ?>
        <nav class="topnav">
            <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
                <a href="<?= BASE_URL ?>/admin/users.php">Users</a>
                <a href="<?= BASE_URL ?>/admin/toilets.php">Toilets</a>
                <a href="<?= BASE_URL ?>/admin/history.php">History</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/user/dashboard.php">My Toilets</a>
                <a href="<?= BASE_URL ?>/user/history.php">History</a>
            <?php endif; ?>
            <span class="topnav-user">👤 <?= e($user['full_name']) ?> (<?= e(ucfirst($user['role'])) ?>)</span>
            <a href="<?= BASE_URL ?>/change_password.php">Change Password</a>
            <a href="<?= BASE_URL ?>/logout.php" class="logout-link">Logout</a>
        </nav>
        <?php endif; ?>
    </div>
</header>
<main class="page-container">
<?php foreach (get_flashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endforeach; ?>

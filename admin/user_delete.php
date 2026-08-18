<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/admin/users.php');
}
verify_csrf();

$pdo = get_db();
$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'student'");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('error', 'User not found.');
    redirect(BASE_URL . '/admin/users.php');
}

/*
 * We deliberately do NOT hard-delete the user row. toilet_sessions keeps a
 * foreign key to user_id, and check-in/check-out history must remain
 * intact for accountability even after an account is removed. Instead we
 * deactivate the login (is_active = 0, so they can no longer sign in) and
 * drop their toilet assignments (so they no longer appear as "current"
 * users of any toilet). Their past session records are untouched.
 */
$pdo->beginTransaction();
try {
    $pdo->prepare('DELETE FROM user_toilets WHERE user_id = ?')->execute([$id]);
    $pdo->prepare('UPDATE users SET is_active = 0 WHERE id = ?')->execute([$id]);
    $pdo->commit();
    set_flash('success', 'User removed. Their login has been disabled and toilet assignments cleared; past history is preserved.');
} catch (Throwable $e) {
    $pdo->rollBack();
    set_flash('error', 'Could not remove user. Please try again.');
}

redirect(BASE_URL . '/admin/users.php');

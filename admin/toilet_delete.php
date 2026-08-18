<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/admin/toilets.php');
}
verify_csrf();

$pdo = get_db();
$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM toilets WHERE id = ?');
$stmt->execute([$id]);
$toilet = $stmt->fetch();

if (!$toilet) {
    set_flash('error', 'Toilet not found.');
    redirect(BASE_URL . '/admin/toilets.php');
}

// Block deletion while a check-in is currently active for this toilet -
// an admin should resolve/investigate that before removing the toilet.
$activeStmt = $pdo->prepare("SELECT COUNT(*) FROM toilet_sessions WHERE toilet_id = ? AND status = 'active'");
$activeStmt->execute([$id]);
if ((int)$activeStmt->fetchColumn() > 0) {
    set_flash('error', 'This toilet has an active check-in in progress and cannot be removed right now.');
    redirect(BASE_URL . '/admin/toilets.php');
}

/*
 * As with users, we never hard-delete a toilet: toilet_sessions/session_photos
 * history must remain intact. We deactivate it (is_active = 0, hidden from
 * students) and clear its assignments; the visit history stays queryable
 * from Admin > History.
 */
$pdo->beginTransaction();
try {
    $pdo->prepare('DELETE FROM user_toilets WHERE toilet_id = ?')->execute([$id]);
    $pdo->prepare('UPDATE toilets SET is_active = 0 WHERE id = ?')->execute([$id]);
    $pdo->commit();
    set_flash('success', 'Toilet removed. It is now hidden from students and unassigned; past history is preserved.');
} catch (Throwable $e) {
    $pdo->rollBack();
    set_flash('error', 'Could not remove toilet. Please try again.');
}

redirect(BASE_URL . '/admin/toilets.php');

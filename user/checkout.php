<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('student');
$user = current_user();
$pdo = get_db();

$toiletId = (int)($_GET['toilet_id'] ?? $_POST['toilet_id'] ?? 0);

if (!user_can_access_toilet($user['id'], $toiletId)) {
    set_flash('error', 'You are not assigned to that toilet.');
    redirect(BASE_URL . '/user/dashboard.php');
}

$stmt = $pdo->prepare('SELECT * FROM toilets WHERE id = ?');
$stmt->execute([$toiletId]);
$toilet = $stmt->fetch();
if (!$toilet) {
    set_flash('error', 'Toilet not found.');
    redirect(BASE_URL . '/user/dashboard.php');
}

/*
 * Core business rule: a user may only check out of a toilet for which
 * they hold an active (not yet checked-out) check-in session. We look
 * this up fresh on every load/submit rather than trusting a hidden
 * session_id field, so it can't be tampered with or replayed.
 */
function get_my_active_session_for_toilet(PDO $pdo, int $userId, int $toiletId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT * FROM toilet_sessions WHERE toilet_id = ? AND user_id = ? AND status = 'active' LIMIT 1"
    );
    $stmt->execute([$toiletId, $userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

$activeSession = get_my_active_session_for_toilet($pdo, $user['id'], $toiletId);

if (!$activeSession) {
    set_flash('error', 'You do not have an active check-in for this toilet, so you cannot check out. Please check in first.');
    redirect(BASE_URL . '/user/toilet_home.php?toilet_id=' . $toiletId);
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // Re-verify at submit time: the session must still exist, still be
    // active, and still belong to this user and this toilet. This closes
    // the window for double-submits or an already-completed session being
    // checked out a second time.
    $stmt = $pdo->prepare('SELECT * FROM toilet_sessions WHERE id = ? FOR UPDATE');
    $pdo->beginTransaction();
    $stmt->execute([$activeSession['id']]);
    $freshSession = $stmt->fetch();

    if (!$freshSession || $freshSession['status'] !== 'active'
        || (int)$freshSession['user_id'] !== (int)$user['id']
        || (int)$freshSession['toilet_id'] !== $toiletId) {
        $pdo->rollBack();
        set_flash('error', 'This check-in is no longer active (it may have already been checked out). Please refresh and try again.');
        redirect(BASE_URL . '/user/toilet_home.php?toilet_id=' . $toiletId);
    }

    $comment = trim($_POST['comment'] ?? '');

    if (empty($_FILES['photos']) || empty($_FILES['photos']['name'][0])) {
        $errors[] = 'Please upload at least one photo showing the toilet condition after cleaning/use.';
        $pdo->rollBack();
    } else {
        try {
            // The original check-in fields are never touched here - only
            // the check-out fields are written, and only once, keeping the
            // check-in a permanent, unaltered piece of history.
            $upd = $pdo->prepare(
                "UPDATE toilet_sessions
                 SET checkout_time = NOW(), checkout_comment = ?, status = 'completed'
                 WHERE id = ? AND status = 'active'"
            );
            $upd->execute([$comment ?: null, $freshSession['id']]);

            if ($upd->rowCount() === 0) {
                // Someone else / another tab beat us to it.
                $pdo->rollBack();
                set_flash('error', 'This check-in was already checked out.');
                redirect(BASE_URL . '/user/toilet_home.php?toilet_id=' . $toiletId);
            }

            $photoErrors = save_session_photos($freshSession['id'], 'checkout', 'photos');
            $pdo->commit();

            if ($photoErrors) {
                set_flash('error', 'Checked out, but some photos had problems: ' . implode(' ', $photoErrors));
            } else {
                set_flash('success', 'Checked out successfully at ' . date('h:i A') . '. Thank you!');
            }
            redirect(BASE_URL . '/user/toilet_home.php?toilet_id=' . $toiletId);
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Something went wrong while checking out. Please try again.';
        }
    }
}

$pageTitle = 'Check Out - ' . $toilet['code'];
require_once __DIR__ . '/../includes/header.php';
?>

<p><a href="<?= BASE_URL ?>/user/toilet_home.php?toilet_id=<?= $toiletId ?>">&larr; Back</a></p>

<h1>Check Out</h1>
<p class="page-subtitle"><?= e($toilet['code']) ?> &ndash; <?= e($toilet['name']) ?></p>

<div class="alert alert-info">
    You checked in at <strong><?= format_datetime($activeSession['checkin_time']) ?></strong>.
</div>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card" style="max-width:560px;">
    <form method="post" action="" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="toilet_id" value="<?= $toiletId ?>">

        <div class="form-group">
            <label for="photos">Photos of toilet condition (after)</label>
            <input type="file" id="photos" name="photos[]" accept="image/*" capture="environment" multiple required>
            <div class="help-text">You can select multiple photos. JPG, PNG or WEBP, up to 5MB each.</div>
        </div>

        <div class="form-group">
            <label for="comment">Comment (optional)</label>
            <textarea id="comment" name="comment" placeholder="e.g. Floor cleaned and rubbish removed."></textarea>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-warning">Submit Check Out</button>
            <a href="<?= BASE_URL ?>/user/toilet_home.php?toilet_id=<?= $toiletId ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

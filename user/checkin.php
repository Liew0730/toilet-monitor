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

$stmt = $pdo->prepare('SELECT * FROM toilets WHERE id = ? AND is_active = 1');
$stmt->execute([$toiletId]);
$toilet = $stmt->fetch();
if (!$toilet) {
    set_flash('error', 'Toilet not found or no longer active.');
    redirect(BASE_URL . '/user/dashboard.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // Re-check business rule at submit time too (not just page load) to
    // avoid a race where the user already has an active session.
    $existing = get_active_session_for_user($user['id']);
    if ($existing) {
        set_flash('error', 'You already have an active check-in at ' . $existing['toilet_code'] . '. Please check out there first.');
        redirect(BASE_URL . '/user/toilet_home.php?toilet_id=' . $toiletId);
    }

    $comment = trim($_POST['comment'] ?? '');

    if (empty($_FILES['photos']) || empty($_FILES['photos']['name'][0])) {
        $errors[] = 'Please upload at least one photo showing the toilet condition.';
    }

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare(
                "INSERT INTO toilet_sessions (toilet_id, user_id, checkin_time, checkin_comment, status)
                 VALUES (?, ?, NOW(), ?, 'active')"
            );
            $ins->execute([$toiletId, $user['id'], $comment ?: null]);
            $sessionId = (int)$pdo->lastInsertId();

            $photoErrors = save_session_photos($sessionId, 'checkin', 'photos');

            $pdo->commit();

            if ($photoErrors) {
                set_flash('error', 'Checked in, but some photos had problems: ' . implode(' ', $photoErrors));
            } else {
                set_flash('success', 'Checked in successfully at ' . date('h:i A') . '.');
            }
            redirect(BASE_URL . '/user/toilet_home.php?toilet_id=' . $toiletId);
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Something went wrong while checking in. Please try again.';
        }
    }
}

$pageTitle = 'Check In - ' . $toilet['code'];
require_once __DIR__ . '/../includes/header.php';
?>

<p><a href="<?= BASE_URL ?>/user/toilet_home.php?toilet_id=<?= $toiletId ?>">&larr; Back</a></p>

<h1>Check In</h1>
<p class="page-subtitle"><?= e($toilet['code']) ?> &ndash; <?= e($toilet['name']) ?></p>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card" style="max-width:560px;">
    <form method="post" action="" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="toilet_id" value="<?= $toiletId ?>">

        <div class="form-group">
            <label>Photos of toilet condition (before) <span class="text-danger">*</span></label>
            <div class="camera-uploader-widget">
                <input type="file" id="photos" name="photos[]" accept="image/*" capture="environment" multiple required style="display:none;">

                <div class="camera-controls-bar">
                    <button type="button" class="btn-camera btn-open-camera">
                        📷 Open Live Camera
                    </button>
                    <button type="button" class="btn-camera btn-camera-sec btn-choose-file">
                        📁 Select from Album/Files
                    </button>
                    <span class="photo-count-badge"></span>
                </div>

                <!-- Live Camera Viewport -->
                <div class="camera-box">
                    <div class="camera-video-wrapper">
                        <video class="camera-video" playsinline muted autoplay></video>
                        <div class="camera-overlay-grid"></div>
                    </div>
                    <div class="camera-actions-bar">
                        <button type="button" class="camera-tool-btn btn-switch-camera" title="Switch Camera">🔄 Switch</button>
                        <button type="button" class="btn-snap btn-snap-photo" title="Take Snapshot">📸</button>
                        <button type="button" class="camera-tool-btn btn-close-camera" title="Close Camera">✖ Close</button>
                    </div>
                </div>

                <!-- Drag and drop zone -->
                <div class="camera-dropzone btn-choose-file">
                    <div class="camera-dropzone-icon">📸</div>
                    <div class="camera-dropzone-text">Click <strong>"Open Live Camera"</strong> to snap photos directly, or drop/browse images here</div>
                    <div class="help-text">Supports JPG, PNG, WEBP &bull; Max 5MB each &bull; Multiple photos supported</div>
                </div>

                <!-- Captured / selected photos preview list -->
                <div class="camera-preview-list"></div>
            </div>
        </div>

        <div class="form-group">
            <label for="comment">Comment</label>
            <textarea id="comment" name="comment" placeholder="e.g. Floor wet and rubbish bin full."></textarea>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Submit Check In</button>
            <a href="<?= BASE_URL ?>/user/toilet_home.php?toilet_id=<?= $toiletId ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

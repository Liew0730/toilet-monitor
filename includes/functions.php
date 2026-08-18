<?php
/**
 * General-purpose helper functions shared across the application.
 */

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Flash message helpers (stored in session, shown once, then cleared).
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(400);
        die('Invalid or expired form submission (CSRF check failed). Please go back and try again.');
    }
}

function format_datetime(?string $dt): string
{
    if (!$dt) {
        return '-';
    }
    $ts = strtotime($dt);
    return $ts ? date('d M Y, h:i A', $ts) : '-';
}

/* ---------------------------------------------------------------------
 * Toilet / assignment helpers
 * ------------------------------------------------------------------- */

/**
 * Returns the list of toilets assigned to a given user.
 */
function get_user_toilets(int $userId): array
{
    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT t.* FROM toilets t
         INNER JOIN user_toilets ut ON ut.toilet_id = t.id
         WHERE ut.user_id = ? AND t.is_active = 1
         ORDER BY t.code'
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/**
 * Checks whether a user is allowed to use (assigned to) a given toilet.
 */
function user_can_access_toilet(int $userId, int $toiletId): bool
{
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT 1 FROM user_toilets WHERE user_id = ? AND toilet_id = ? LIMIT 1');
    $stmt->execute([$userId, $toiletId]);
    return (bool)$stmt->fetchColumn();
}

/**
 * Returns the user's currently active session (any toilet), or null.
 * A user is only ever allowed one active (checked-in, not yet checked-out)
 * session at a time, which keeps the "must check in before check out"
 * rule unambiguous and prevents someone being "in" two toilets at once.
 */
function get_active_session_for_user(int $userId): ?array
{
    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT ts.*, t.code AS toilet_code, t.name AS toilet_name
         FROM toilet_sessions ts
         INNER JOIN toilets t ON t.id = ts.toilet_id
         WHERE ts.user_id = ? AND ts.status = 'active'
         LIMIT 1"
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Fetches photos for a session, optionally filtered by type
 * ('checkin' | 'checkout'). Returns rows ordered by upload time.
 */
function get_session_photos(int $sessionId, ?string $type = null): array
{
    $pdo = get_db();
    if ($type) {
        $stmt = $pdo->prepare(
            'SELECT * FROM session_photos WHERE session_id = ? AND photo_type = ? ORDER BY id'
        );
        $stmt->execute([$sessionId, $type]);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM session_photos WHERE session_id = ? ORDER BY photo_type, id');
        $stmt->execute([$sessionId]);
    }
    return $stmt->fetchAll();
}

/**
 * Handles uploading one or more photos for a session and inserts the
 * session_photos rows. Returns an array of error strings (empty = success).
 * Skips silently if no files were actually chosen (upload is optional
 * on check-out comments-only submissions, but required by the calling
 * page for check-in/out per business rules if desired).
 */
function save_session_photos(int $sessionId, string $type, string $fieldName): array
{
    $errors = [];

    if (empty($_FILES[$fieldName]) || empty($_FILES[$fieldName]['name'][0])) {
        return $errors;
    }

    $files = $_FILES[$fieldName];
    $count = count($files['name']);

    $targetDir = rtrim(UPLOAD_DIR, '/') . '/session_' . $sessionId . '/' . $type;
    if (!is_dir($targetDir)) {
        if (!mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            $errors[] = 'Could not create upload directory.';
            return $errors;
        }
    }

    $pdo = get_db();
    $insert = $pdo->prepare(
        'INSERT INTO session_photos (session_id, photo_type, file_path, original_name) VALUES (?, ?, ?, ?)'
    );

    for ($i = 0; $i < $count; $i++) {
        if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
            $errors[] = 'Upload error for file: ' . e($files['name'][$i]);
            continue;
        }
        if ($files['size'][$i] > MAX_PHOTO_SIZE) {
            $errors[] = e($files['name'][$i]) . ' is too large (max ' . (MAX_PHOTO_SIZE / 1024 / 1024) . 'MB).';
            continue;
        }

        $ext = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_PHOTO_EXT, true)) {
            $errors[] = e($files['name'][$i]) . ' has an unsupported file type.';
            continue;
        }

        // Verify it's really an image (basic MIME/content sanity check).
        $imgInfo = @getimagesize($files['tmp_name'][$i]);
        if ($imgInfo === false) {
            $errors[] = e($files['name'][$i]) . ' does not appear to be a valid image.';
            continue;
        }

        $safeName = bin2hex(random_bytes(8)) . '.' . $ext;
        $destPath = $targetDir . '/' . $safeName;

        if (!move_uploaded_file($files['tmp_name'][$i], $destPath)) {
            $errors[] = 'Failed to save ' . e($files['name'][$i]) . '.';
            continue;
        }

        $relativePath = 'session_' . $sessionId . '/' . $type . '/' . $safeName;
        $insert->execute([$sessionId, $type, $relativePath, $files['name'][$i]]);
    }

    return $errors;
}

/**
 * Recursively deletes a directory (used when purging a toilet's photo
 * folder is ever required by an admin maintenance task).
 */
function delete_directory(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = array_diff(scandir($dir), ['.', '..']);
    foreach ($items as $item) {
        $path = $dir . '/' . $item;
        is_dir($path) ? delete_directory($path) : unlink($path);
    }
    rmdir($dir);
}

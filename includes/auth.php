<?php
/**
 * Authentication / session helpers.
 * Must be included (after config/db.php) at the top of every protected page.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Returns the currently logged-in user's row from the session, or null.
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function is_admin(): bool
{
    return is_logged_in() && $_SESSION['user']['role'] === 'admin';
}

/**
 * Redirects to login page if not authenticated.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        redirect(BASE_URL . '/index.php');
    }
}

/**
 * Redirects away if the logged-in user does not have the given role.
 */
function require_role(string $role): void
{
    require_login();
    if ($_SESSION['user']['role'] !== $role) {
        // Send them to their own home instead of a bare error.
        if ($_SESSION['user']['role'] === 'admin') {
            redirect(BASE_URL . '/admin/dashboard.php');
        } else {
            redirect(BASE_URL . '/user/dashboard.php');
        }
    }
}

/**
 * Attempts to log a user in. Returns true on success.
 */
function attempt_login(string $username, string $password): bool
{
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    // Regenerate session id on privilege change to prevent session fixation.
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id'                   => (int)$user['id'],
        'username'             => $user['username'],
        'full_name'            => $user['full_name'],
        'role'                 => $user['role'],
        'must_change_password' => (bool)$user['must_change_password'],
    ];

    return true;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/**
 * Keeps the session's cached full_name/role in sync if changed elsewhere
 * (not strictly required, but handy after profile edits).
 */
function refresh_session_user(array $userRow): void
{
    $_SESSION['user']['full_name'] = $userRow['full_name'];
    $_SESSION['user']['role'] = $userRow['role'];
    $_SESSION['user']['must_change_password'] = (bool)$userRow['must_change_password'];
}

<?php
/**
 * Database connection configuration.
 * Update these values to match your hosting environment.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'toilet_monitor');
define('DB_USER', 'root');
define('DB_PASS', 'kimfar0730');
define('DB_CHARSET', 'utf8mb4');

// Base URL of the application (no trailing slash). Auto-detected dynamically
// from server environment so styles and links work whether accessed via
// http://localhost/toilet-monitor or root/vhost/php built-in server.
if (!defined('BASE_URL')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/') : '';
    $projectRoot = rtrim(str_replace('\\', '/', realpath(__DIR__ . '/..')), '/');
    if ($docRoot !== '' && str_starts_with($projectRoot, $docRoot)) {
        $detectedBase = substr($projectRoot, strlen($docRoot));
        define('BASE_URL', rtrim($detectedBase, '/'));
    } else {
        define('BASE_URL', '/toilet-monitor');
    }
}

// Absolute filesystem path to the uploads directory (must be writable by
// the web server user) and the public URL prefix used to display photos.
define('UPLOAD_DIR', __DIR__ . '/../uploads');
define('UPLOAD_URL', BASE_URL . '/uploads');

// Max upload size per photo (bytes) and allowed extensions.
define('MAX_PHOTO_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_PHOTO_EXT', ['jpg', 'jpeg', 'png', 'webp']);

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=3307;dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die('Database connection failed. Please contact the administrator.');
        }
    }
    return $pdo;
}

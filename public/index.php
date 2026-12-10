<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap/app.php';
require ROOT . '/app/Views/layout.php';
require ROOT . '/app/Controllers/site.php';
require ROOT . '/app/Controllers/accounts.php';
require ROOT . '/app/Controllers/portals.php';
require ROOT . '/app/Controllers/admin.php';

ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax']);
session_start();
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; style-src 'self' 'unsafe-inline'");
header('Cache-Control: no-store');
if (isset($_SESSION['uid']) && time() - ($_SESSION['last_seen'] ?? 0) > 3600) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_seen'] = time();
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

try {
    require ROOT . '/routes/web.php';
} catch (DomainException $error) {
    http_response_code(422);
    layout('Please review your submission', '<div class="container section"><p>' . e($error->getMessage()) . '</p><button type="button" class="btn btn-outline-primary" data-back>Return to form</button></div>');
} catch (Throwable $error) {
    audit('application_error', 'application', get_class($error), 'error');
    error_log('Nexora error ' . get_class($error) . ' (' . $error->getCode() . ') at ' . basename($error->getFile()) . ':' . $error->getLine());
    abort(500);
}


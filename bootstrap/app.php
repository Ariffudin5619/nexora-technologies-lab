<?php
declare(strict_types=1);

const ROOT = __DIR__ . '/..';
$settings = is_file(ROOT . '/.env') ? parse_ini_file(ROOT . '/.env', false, INI_SCANNER_RAW) : [];
function env(string $key, string $default = ''): string {
    global $settings;
    $value = getenv($key);
    return $value === false ? ($settings[$key] ?? $default) : $value;
}
date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Kuala_Lumpur'));

function db(): PDO {
    static $connection;
    return $connection ??= new PDO(
        'mysql:host=' . env('DB_HOST', '127.0.0.1') . ';port=' . env('DB_PORT', '3306') .
        ';dbname=' . env('DB_DATABASE', 'nexora_db') . ';charset=utf8mb4',
        env('DB_USERNAME', 'nexora_app'), env('DB_PASSWORD'),
        [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
}

function query(string $sql, array $params = []): PDOStatement {
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}
function rows(string $sql, array $params = []): array { return query($sql, $params)->fetchAll(); }
function row(string $sql, array $params = []): ?array { return query($sql, $params)->fetch() ?: null; }
function scalar(string $sql, array $params = []): mixed { return query($sql, $params)->fetchColumn(); }
function insert(string $table, array $data): int {
    $columns = implode(', ', array_keys($data));
    $params = implode(', ', array_fill(0, count($data), '?'));
    query("INSERT INTO $table ($columns) VALUES ($params)", array_values($data));
    return (int) db()->lastInsertId();
}
function transaction(callable $work): mixed {
    db()->beginTransaction();
    try {
        $result = $work();
        db()->commit();
        return $result;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

function e(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money(mixed $value): string { return 'RM ' . number_format((float) $value, 2); }
function input(string $key, int $limit = 10000): string {
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || strlen($value) > $limit) {
        throw new DomainException('One of the fields exceeds its allowed length.');
    }
    return trim($value);
}
function required(string $key, int $limit = 255): string {
    $value = input($key, $limit);
    if ($value === '') {
        throw new DomainException('Complete all required fields.');
    }
    return $value;
}
function email(): string {
    $value = strtolower(required('email'));
    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Enter a valid email address.');
    }
    return $value;
}
function redirect(string $url, string $message = ''): never {
    if ($message !== '') {
        $_SESSION['message'] = $message;
    }
    header('Location: ' . $url, true, 303);
    exit;
}
function abort(int $status): never {
    http_response_code($status);
    $titles = [403 => 'Access denied', 404 => 'Page unavailable', 500 => 'Service temporarily unavailable'];
    layout($titles[$status], '<div class="container section"><p>Return to the homepage or try again later.</p><a class="btn btn-primary" href="/">Nexora homepage</a></div>');
    exit;
}
function actor(): ?array {
    static $checked = false, $result = null;
    if (!$checked && isset($_SESSION['uid'])) {
        $result = row("SELECT u.*,r.code AS role,r.label AS role_label FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND u.status='Active'", [$_SESSION['uid']]);
        if (!$result || !hash_equals(hash('sha256', $result['password_hash']), $_SESSION['credential'] ?? '')) {
            $_SESSION = [];
            session_regenerate_id(true);
            $result = null;
        }
    }
    $checked = true;
    return $result;
}
function role(string ...$roles): array {
    $user = actor();
    if (!$user) {
        redirect('/login');
    }
    if (!in_array($user['role'], $roles, true)) {
        audit('access_denied', 'portal', 'access', 'denied');
        abort(403);
    }
    return $user;
}
function area(array $user): string {
    return match ($user['role']) { 'customer' => '/customer', 'admin' => '/admin', default => '/employee' };
}
function audit(string $event, string $resource, string $action, string $result = 'success', ?int $user = null): void {
    static $request;
    $data = [
        'user_id' => $user ?? ($_SESSION['uid'] ?? null), 'event' => $event,
        'source_ip' => $_SERVER['REMOTE_ADDR'] ?? '', 'request_id' => $request ??= bin2hex(random_bytes(12)),
        'resource' => $resource, 'action' => $action, 'result' => $result
    ];
    $directory = ROOT . '/storage/logs';
    if (!is_dir($directory)) {
        @mkdir($directory, 0750, true);
    }
    $line = json_encode(['time' => date(DATE_ATOM)] + $data, JSON_INVALID_UTF8_SUBSTITUTE);
    if (@file_put_contents($directory . '/application.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
        error_log($line);
    }
    try { insert('audit_logs', $data); } catch (Throwable) { error_log('Nexora audit database write failed'); }
}
function csrf(): string {
    return '<input type="hidden" name="_csrf" value="' . e($_SESSION['csrf'] ??= bin2hex(random_bytes(32))) . '">';
}
function checkCsrf(): void {
    $sent = $_POST['_csrf'] ?? null;
    if (!is_string($sent) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        abort(403);
    }
}
function upload(string $field): ?array {
    $file = $_FILES[$field] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $type = $file['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : '';
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($file['size'] > (int) env('UPLOAD_MAX_SIZE', '5242880') ||
        !in_array($extension, ['txt', 'pdf'], true) ||
        !in_array($type, $extension === 'pdf' ? ['application/pdf'] : ['text/plain'], true)) {
        throw new DomainException('Choose a PDF or plain text file within the upload limit.');
    }
    $key = bin2hex(random_bytes(24));
    $directory = ROOT . '/storage/uploads';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Upload directory unavailable.');
    }
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $key)) {
        throw new RuntimeException('Upload could not be stored.');
    }
    return ['original_name' => substr(basename(str_replace('\\', '/', $file['name'])), 0, 180), 'storage_key' => $key];
}
function download(array $file): never {
    if (!preg_match('/\A[a-f0-9]{48}\z/D', $file['storage_key'])) {
        abort(404);
    }
    $path = ROOT . '/storage/uploads/' . $file['storage_key'];
    if (!is_file($path)) {
        abort(404);
    }
    audit('document_download', $file['storage_key'], 'download');
    header('Content-Type: application/octet-stream');
    header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($file['original_name']));
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}
function discardUpload(?array $file): void {
    if ($file) {
        @unlink(ROOT . '/storage/uploads/' . $file['storage_key']);
    }
}
function notify(int $userId, string $message): void {
    insert('notifications', ['user_id' => $userId, 'body' => $message]);
}


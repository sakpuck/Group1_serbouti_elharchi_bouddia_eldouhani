<?php
// config/db.php — Connexion sécurisée MySQLi, Session, CSRF, Flash & Identité KARDIà

require_once __DIR__ . '/env.php';

if (!defined('HOSPITAL_NAME')) {
    define('HOSPITAL_NAME', env_val('HOSPITAL_NAME', 'KARDIà - CENTRE HOSPITALIER'));
    define('HOSPITAL_SHORT', 'KARDIà');
    define('HOSPITAL_ADDRESS', env_val('HOSPITAL_ADDRESS', 'Avenue Mohammed VI, Guéliz, Marrakech, Maroc'));
    define('HOSPITAL_PHONE', env_val('HOSPITAL_PHONE', '+212 5 22 00 00 00'));
    define('HOSPITAL_EMAIL_DOMAIN', env_val('HOSPITAL_EMAIL_DOMAIN', 'kardia-ho.ma'));
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $isHttps,
    ]);
    session_start();
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
// SETUP OF DATABASE CONN
$dbHost = env_val('HMS_DB_HOST', 'localhost');
$dbUser = env_val('HMS_DB_USER', 'root');
$dbPass = getenv('HMS_DB_PASS') !== false ? (string)getenv('HMS_DB_PASS') : '';
$dbName = env_val('HMS_DB_NAME', 'hopital');
$dbPort = (int)env_val('HMS_DB_PORT', '3306');

try {
    $conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('[KARDIA DB ERROR] ' . $e->getMessage());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "DB connection failed: " . $e->getMessage() . "\n");
        exit(1);
    }
    http_response_code(500);
    die('Erreur de connexion à la base de données. Vérifiez le service MySQL.');
}

function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('Requête invalide (jeton CSRF expiré ou manquant). Veuillez recharger la page.');
    }
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $message];
}

function get_flash(): ?array {
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function set_one_time_secret(array $payload): void {
    $_SESSION['one_time_secret'] = $payload;
}

function get_one_time_secret(): ?array {
    if (empty($_SESSION['one_time_secret'])) {
        return null;
    }
    $secret = $_SESSION['one_time_secret'];
    unset($_SESSION['one_time_secret']);
    return $secret;
}

function app_base_url(): string {
    $envUrl = rtrim(env_val('APP_URL', ''), '/');
    if (PHP_SAPI === 'cli') {
        return $envUrl !== '' ? $envUrl : 'http://localhost/hopital';
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    if (strpos($script, '/actions/') !== false || strpos($script, '/cron/') !== false) {
        $dir = rtrim(dirname(dirname($script)), '/');
    } else {
        $dir = rtrim(dirname($script), '/');
    }
    return $scheme . '://' . $host . ($dir === '' || $dir === '.' ? '' : $dir);
}

function client_ip(): string {
    return substr($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', 0, 45);
}

function table_exists(mysqli $conn, string $tableName): bool {
    static $cache = [];
    if (isset($cache[$tableName])) {
        return $cache[$tableName];
    }
    try {
        $safe = $conn->real_escape_string($tableName);
        $res = $conn->query("SHOW TABLES LIKE '{$safe}'");
        $cache[$tableName] = ($res && $res->num_rows > 0);
    } catch (Throwable $e) {
        $cache[$tableName] = false;
    }
    return $cache[$tableName];
}
